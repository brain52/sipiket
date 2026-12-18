<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\Lateness;
use App\Models\Student;
use App\Models\StudentPermit;
use App\Models\TeacherAttendance;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $todayStr = $today->format('Y-m-d');
        $start7Days = $today->copy()->subDays(6)->format('Y-m-d');

        // 1. Data Statistik Atas (Hanya siswa aktif & data tahun berjalan)
        $stats = [
            'total_students' => Student::active()->count(),
            'lateness_today' => Lateness::activeYear()->whereDate('date', $todayStr)->count(),
            'violation_today' => Violation::activeYear()->whereDate('date', $todayStr)->count(),
            'absence_today' => Absence::activeYear()->whereDate('date', $todayStr)->count(),
        ];

        // 1.5 Statistik Izin Keluar & Absen Guru + Pengingat Absen Pribadi
        $siswaIzin = StudentPermit::activeYear()->whereDate('created_at', $todayStr)->count();
        $guruHadir = TeacherAttendance::whereDate('date', $todayStr)->count();
        $guruTelat = TeacherAttendance::whereDate('date', $todayStr)->where('status', 'terlambat')->count();
        $myAttendance = TeacherAttendance::where('user_id', auth()->id())->whereDate('date', $todayStr)->first();

        // 2. Riwayat Terbaru (5 Catatan Terakhir Tahun Berjalan)
        $recent_latenesses = Lateness::activeYear()
            ->with(['student.classRoom', 'handler'])
            ->latest('date')
            ->latest('id')
            ->take(5)
            ->get();

        $recent_violations = Violation::activeYear()
            ->with(['student.classRoom', 'handler'])
            ->latest('date')
            ->latest('id')
            ->take(5)
            ->get();

        // 3. Data Grafik 7 Hari Terakhir (3 Query Agregasi GROUP BY, bukan 21 query loop)
        $latenessByDate = Lateness::activeYear()
            ->whereBetween('date', [$start7Days, $todayStr])
            ->select('date', DB::raw('COUNT(*) as total'))
            ->groupBy('date')
            ->pluck('total', 'date');

        $violationByDate = Violation::activeYear()
            ->whereBetween('date', [$start7Days, $todayStr])
            ->select('date', DB::raw('COUNT(*) as total'))
            ->groupBy('date')
            ->pluck('total', 'date');

        $absenceByDate = Absence::activeYear()
            ->whereBetween('date', [$start7Days, $todayStr])
            ->select('date', DB::raw('COUNT(*) as total'))
            ->groupBy('date')
            ->pluck('total', 'date');

        $labels = [];
        $latenessData = [];
        $violationData = [];
        $absenceData = [];

        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $dateKey = $d->format('Y-m-d');
            $labels[] = $d->format('d M');
            $latenessData[] = (int) ($latenessByDate[$dateKey] ?? 0);
            $violationData[] = (int) ($violationByDate[$dateKey] ?? 0);
            $absenceData[] = (int) ($absenceByDate[$dateKey] ?? 0);
        }

        // 4. Data Top 5 (Dengan Eager Loading classRoom & Filter Siswa Aktif)
        $topLatenesses = Student::active()
            ->with('classRoom:id,name')
            ->withCount(['latenesses' => fn ($q) => $q->where('is_archived', false)])
            ->whereHas('latenesses', fn ($q) => $q->where('is_archived', false))
            ->orderByDesc('latenesses_count')
            ->limit(5)
            ->get();

        $topViolations = Student::active()
            ->with('classRoom:id,name')
            ->withCount(['violations' => fn ($q) => $q->where('is_archived', false)])
            ->whereHas('violations', fn ($q) => $q->where('is_archived', false))
            ->orderByDesc('violations_count')
            ->limit(5)
            ->get();

        $topAbsences = Student::active()
            ->with('classRoom:id,name')
            ->withCount(['absences' => fn ($q) => $q->where('is_archived', false)])
            ->whereHas('absences', fn ($q) => $q->where('is_archived', false))
            ->orderByDesc('absences_count')
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'stats',
            'siswaIzin',
            'guruHadir',
            'guruTelat',
            'myAttendance',
            'recent_latenesses',
            'recent_violations',
            'labels',
            'latenessData',
            'violationData',
            'absenceData',
            'topLatenesses',
            'topViolations',
            'topAbsences'
        ));
    }
}
