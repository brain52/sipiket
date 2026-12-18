<?php

namespace App\Http\Controllers;

use App\Exports\DisciplineDetailExport;
use App\Exports\DisciplineSummaryExport;
use App\Models\Absence;
use App\Models\ClassRoom;
use App\Models\Lateness;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Violation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    private function resolveDateRange(Request $request, bool $defaultEndOfMonth = false): array
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if (!is_string($startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = now()->startOfMonth()->format('Y-m-d');
        }

        if (!is_string($endDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = $defaultEndOfMonth
                ? now()->endOfMonth()->format('Y-m-d')
                : now()->format('Y-m-d');
        }

        return [$startDate, $endDate];
    }

    private function resolvePeriod(Request $request): string
    {
        $period = trim((string) $request->input('period', 'aktif'));
        return $period !== '' ? $period : 'aktif';
    }

    private function resolvePeriodLabel(string $period): string
    {
        $currentYear = Setting::currentAcademicYear();

        return match ($period) {
            'aktif' => "Tahun Berjalan ({$currentYear})",
            'arsip' => 'Seluruh Arsip Tahun Lalu',
            'semua' => 'Semua Tahun Ajaran (Aktif + Arsip)',
            default => "Tahun Ajaran {$period}",
        };
    }

    private function getArchivedAcademicYears(): array
    {
        $years = collect()
            ->merge(Absence::whereNotNull('academic_year')->where('is_archived', true)->distinct()->pluck('academic_year'))
            ->merge(Lateness::whereNotNull('academic_year')->where('is_archived', true)->distinct()->pluck('academic_year'))
            ->merge(Violation::whereNotNull('academic_year')->where('is_archived', true)->distinct()->pluck('academic_year'))
            ->filter(fn ($y) => trim((string) $y) !== '')
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return $years;
    }

    private function resolveClassLabel(Request $request): string
    {
        if ($request->filled('class_id') && $request->class_id !== 'semua') {
            return ClassRoom::whereKey($request->class_id)->value('name') ?? 'Semua Kelas';
        }

        return 'Semua Kelas';
    }

    private function applyPeriodScope($query, string $period)
    {
        if ($period === 'aktif') {
            return $query->where('is_archived', false);
        }

        if ($period === 'arsip') {
            return $query->where('is_archived', true);
        }

        if ($period === 'semua') {
            return $query;
        }

        return $query->where('academic_year', $period);
    }

    private function buildDetailQuery(string $type, string $startDate, string $endDate, mixed $classId, string $period = 'aktif')
    {
        $query = match ($type) {
            'keterlambatan' => Lateness::query(),
            'pelanggaran' => Violation::query(),
            default => Absence::query(),
        };

        $this->applyPeriodScope($query, $period);

        $query->with(['student.classRoom', 'handler'])
            ->whereBetween('date', [$startDate, $endDate]);

        // Pada tahun berjalan hanya tampilkan siswa aktif; pada arsip/historis sertakan juga siswa yang kini sudah lulus (alumni)
        if ($period === 'aktif') {
            $query->whereHas('student', fn ($q) => $q->where('is_alumni', false));
        }

        if (!empty($classId) && $classId !== 'semua') {
            $query->whereHas('student', fn ($q) => $q->where('class_id', $classId));
        }

        return $query->orderBy('date', 'desc')->orderBy('id', 'desc');
    }

    private function getSummarizedStudents(Request $request, string $startDate, string $endDate, string $period = 'aktif')
    {
        $scopeFn = function ($q) use ($startDate, $endDate, $period) {
            $this->applyPeriodScope($q, $period);
            $q->whereBetween('date', [$startDate, $endDate]);
        };

        $query = ($period === 'aktif' ? Student::active() : Student::query())
            ->with('classRoom:id,name')
            ->withCount([
                'latenesses' => $scopeFn,
                'violations' => $scopeFn,
                'absences' => $scopeFn,
                'absences as sakit_count' => fn ($q) => tap($q, $scopeFn)->whereIn('status', ['Sakit', 'sakit']),
                'absences as izin_count' => fn ($q) => tap($q, $scopeFn)->whereIn('status', ['Izin', 'izin']),
                'absences as alpa_count' => fn ($q) => tap($q, $scopeFn)->whereIn('status', ['Alpa', 'alpa']),
            ])
            ->withSum([
                'violations as violation_points_sum' => $scopeFn,
            ], 'points');

        if ($request->filled('class_id') && $request->class_id !== 'semua') {
            $query->where('class_id', $request->class_id);
        }

        return $query->get()
            ->filter(fn ($s) => ($s->latenesses_count + $s->violations_count + $s->absences_count) > 0)
            ->sortByDesc(fn ($s) => $s->latenesses_count + $s->violations_count + $s->absences_count)
            ->values();
    }

    public function index(Request $request)
    {
        $action = $request->input('action', 'filter');
        $type = in_array($request->input('type'), ['keterlambatan', 'pelanggaran', 'absen'], true)
            ? $request->input('type')
            : 'keterlambatan';

        [$startDate, $endDate] = $this->resolveDateRange($request);
        $classId = $request->input('class_id', 'semua');
        $period = $this->resolvePeriod($request);

        if ($action === 'pdf') {
            return $this->print($request);
        } elseif ($action === 'excel') {
            return $this->excel($request);
        } elseif ($action === 'detail_excel') {
            return $this->detailExcel($request);
        }

        $classes = ClassRoom::orderByRaw("CASE level WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('name', 'asc')
            ->get();

        $currentAcademicYear = Setting::currentAcademicYear();
        $archivedYears = $this->getArchivedAcademicYears();
        $periodLabel = $this->resolvePeriodLabel($period);

        $latenesses = null;
        $violations = null;
        $absences = null;

        if ($type === 'keterlambatan') {
            $latenesses = $this->buildDetailQuery('keterlambatan', $startDate, $endDate, $classId, $period)->paginate(25)->withQueryString();
        } elseif ($type === 'pelanggaran') {
            $violations = $this->buildDetailQuery('pelanggaran', $startDate, $endDate, $classId, $period)->paginate(25)->withQueryString();
        } else {
            $absences = $this->buildDetailQuery('absen', $startDate, $endDate, $classId, $period)->paginate(25)->withQueryString();
        }

        return view('reports.index', compact(
            'classes',
            'latenesses',
            'violations',
            'absences',
            'startDate',
            'endDate',
            'period',
            'periodLabel',
            'currentAcademicYear',
            'archivedYears'
        ));
    }

    public function print(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request, true);
        $period = $this->resolvePeriod($request);
        $periodLabel = $this->resolvePeriodLabel($period);
        $students = $this->getSummarizedStudents($request, $startDate, $endDate, $period);

        $pdf = Pdf::loadView('reports.pdf', compact('students', 'startDate', 'endDate', 'periodLabel'));
        return $pdf->stream('Laporan-Rekap-Kedisiplinan.pdf');
    }

    public function excel(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request, true);
        $period = $this->resolvePeriod($request);
        $periodLabel = $this->resolvePeriodLabel($period);
        $students = $this->getSummarizedStudents($request, $startDate, $endDate, $period);
        $classLabel = $this->resolveClassLabel($request) . " ({$periodLabel})";

        $fileName = "Laporan_Rekap_Kedisiplinan_{$startDate}_sd_{$endDate}.xlsx";

        return Excel::download(
            new DisciplineSummaryExport($students, $startDate, $endDate, $classLabel),
            $fileName
        );
    }

    public function detailExcel(Request $request)
    {
        $type = in_array($request->input('type'), ['keterlambatan', 'pelanggaran', 'absen'], true)
            ? $request->input('type')
            : 'keterlambatan';

        [$startDate, $endDate] = $this->resolveDateRange($request);
        $classId = $request->input('class_id', 'semua');
        $period = $this->resolvePeriod($request);
        $periodLabel = $this->resolvePeriodLabel($period);
        $classLabel = $this->resolveClassLabel($request) . " ({$periodLabel})";
        $records = $this->buildDetailQuery($type, $startDate, $endDate, $classId, $period)->get();

        $typeSlug = match ($type) {
            'keterlambatan' => 'Keterlambatan',
            'pelanggaran' => 'Pelanggaran',
            default => 'Ketidakhadiran',
        };

        $fileName = "Laporan_Rincian_{$typeSlug}_{$startDate}_sd_{$endDate}.xlsx";

        return Excel::download(
            new DisciplineDetailExport($type, $records, $startDate, $endDate, $classLabel),
            $fileName
        );
    }

    public function exportAbsencePdf(Request $request)
    {
        [$start_date, $end_date] = $this->resolveDateRange($request);
        $period = $this->resolvePeriod($request);
        $absences = $this->buildDetailQuery('absen', $start_date, $end_date, $request->input('class_id', 'semua'), $period)->get();

        $pdf = Pdf::loadView('reports.absence_pdf', compact('absences', 'start_date', 'end_date'));
        return $pdf->download('Laporan_Absensi_' . $start_date . '_sd_' . $end_date . '.pdf');
    }

    public function exportAbsenceExcel(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $period = $this->resolvePeriod($request);
        $periodLabel = $this->resolvePeriodLabel($period);
        $classLabel = $this->resolveClassLabel($request) . " ({$periodLabel})";
        $absences = $this->buildDetailQuery('absen', $startDate, $endDate, $request->input('class_id', 'semua'), $period)->get();

        $fileName = "Laporan_Absensi_{$startDate}_sd_{$endDate}.xlsx";

        return Excel::download(
            new DisciplineDetailExport('absen', $absences, $startDate, $endDate, $classLabel),
            $fileName
        );
    }
}
