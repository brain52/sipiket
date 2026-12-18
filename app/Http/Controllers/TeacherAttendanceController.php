<?php

namespace App\Http\Controllers;

use App\Exports\TeacherAttendanceExport;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\TeacherAttendance;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class TeacherAttendanceController extends Controller
{
    private function buildFilteredQuery(Request $request)
    {
        $query = TeacherAttendance::with('user');

        if (auth()->user()->role !== 'admin') {
            $query->where('user_id', auth()->id());
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('start_date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->start_date)) {
            $query->whereDate('date', '>=', $request->start_date);
        }

        if ($request->filled('end_date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->end_date)) {
            $query->whereDate('date', '<=', $request->end_date);
        }

        if ($request->filled('status') && in_array($request->status, ['hadir', 'terlambat', 'izin', 'sakit'], true)) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $baseQuery = $this->buildFilteredQuery($request);

        $summaryRaw = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = [
            'hadir' => (int) ($summaryRaw['hadir'] ?? 0),
            'terlambat' => (int) ($summaryRaw['terlambat'] ?? 0),
            'izin' => (int) ($summaryRaw['izin'] ?? 0),
            'sakit' => (int) ($summaryRaw['sakit'] ?? 0),
        ];

        $attendances = $baseQuery
            ->latest('date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $teachers = auth()->user()->role === 'admin'
            ? User::orderBy('name')->get(['id', 'name', 'role'])
            : collect();

        return view('teacher_attendances.index', compact('attendances', 'summary', 'teachers'));
    }

    public function create()
    {
        Carbon::setLocale('id');
        $now = Carbon::now();
        $today = $now->format('Y-m-d');

        $attendance = TeacherAttendance::where('user_id', auth()->id())
            ->whereDate('date', $today)
            ->first();

        $lateCutoff = Setting::teacherLateCutoff();
        [$cutHour, $cutMinute] = array_map('intval', explode(':', $lateCutoff));
        $timeLimit = Carbon::today()->setHour($cutHour)->setMinute($cutMinute)->setSecond(0);
        $isLate = $now->greaterThan($timeLimit);

        return view('teacher_attendances.create', compact('attendance', 'now', 'isLate', 'lateCutoff'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipe_absen' => 'required|in:masuk,pulang',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ], [
            'latitude.required' => 'Gagal melacak lokasi Anda. Pastikan GPS aktif dan diizinkan!',
            'longitude.required' => 'Gagal melacak lokasi Anda. Pastikan GPS aktif dan diizinkan!',
            'latitude.numeric' => 'Format koordinat GPS tidak valid.',
            'longitude.numeric' => 'Format koordinat GPS tidak valid.',
        ]);

        $setting = Setting::current();

        $distance = $this->calculateDistance(
            (float) $request->latitude,
            (float) $request->longitude,
            (float) $setting->school_lat,
            (float) $setting->school_lng
        );

        if ($distance > (float) $setting->max_radius) {
            $jarakLebih = round($distance - (float) $setting->max_radius);
            return back()->with(
                'error',
                'Anda berada di luar jangkauan sekolah! Jarak Anda saat ini ' . round($distance) . " meter (Lebih {$jarakLebih} meter dari batas maksimal)."
            );
        }

        $todayStr = now()->format('Y-m-d');
        $existing = TeacherAttendance::where('user_id', auth()->id())
            ->whereDate('date', $todayStr)
            ->first();

        if ($existing && in_array($existing->status, ['izin', 'sakit'], true)) {
            return redirect()->route('teacher_attendances.create')
                ->with('error', 'Status kehadiran Anda hari ini sudah tercatat sebagai ' . strtoupper($existing->status) . ' oleh Admin.');
        }

        // PROSES ABSEN PULANG (CLOCK OUT)
        if ($request->tipe_absen === 'pulang') {
            if (!$existing || !$existing->clock_in) {
                return redirect()->route('teacher_attendances.create')
                    ->with('error', 'Gagal absen pulang. Data absen masuk hari ini tidak ditemukan.');
            }

            if ($existing->clock_out) {
                return redirect()->route('teacher_attendances.create')
                    ->with('error', 'Anda sudah melakukan absen pulang hari ini.');
            }

            $existing->update([
                'clock_out' => now()->format('H:i:s'),
            ]);

            ActivityLog::record('Absen Pulang Guru', 'Melakukan presensi pulang pada ' . $existing->clock_out . ' WIB.');

            return redirect()->route('teacher_attendances.create')
                ->with('success', 'Berhasil melakukan absen pulang! Hati-hati di jalan.');
        }

        // PROSES ABSEN MASUK (CLOCK IN) — Cegah penimpaan jam masuk yang sudah tercatat
        if ($existing && $existing->clock_in) {
            return redirect()->route('teacher_attendances.create')
                ->with('error', 'Anda sudah melakukan Absen Masuk hari ini pada pukul ' . Carbon::parse($existing->clock_in)->format('H:i') . ' WIB.');
        }

        $now = Carbon::now();
        $lateCutoff = Setting::teacherLateCutoff();
        [$cutHour, $cutMinute] = array_map('intval', explode(':', $lateCutoff));
        $timeLimit = Carbon::today()->setHour($cutHour)->setMinute($cutMinute)->setSecond(0);
        $isLate = $now->greaterThan($timeLimit);

        if ($isLate) {
            $request->validate([
                'lateness_reason' => 'required|string|max:255',
            ], [
                'lateness_reason.required' => "Anda melewati batas jam masuk ({$lateCutoff} WIB)! Alasan keterlambatan wajib diisi.",
            ]);
        }

        TeacherAttendance::create([
            'user_id' => auth()->id(),
            'date' => $todayStr,
            'clock_in' => $now->format('H:i:s'),
            'status' => $isLate ? 'terlambat' : 'hadir',
            'lateness_reason' => $isLate ? trim($request->lateness_reason) : null,
        ]);

        ActivityLog::record(
            'Absen Masuk Guru',
            'Melakukan presensi masuk pada ' . $now->format('H:i:s') . ' WIB (' . ($isLate ? 'Terlambat' : 'Tepat Waktu') . ').'
        );

        return redirect()->route('teacher_attendances.create')->with('success', 'Absensi Masuk berhasil dicatat!');
    }

    public function storeManual(Request $request)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date_format:Y-m-d',
            'status' => 'required|in:izin,sakit,hadir,terlambat',
            'clock_in' => 'nullable|date_format:H:i',
            'clock_out' => 'nullable|date_format:H:i',
            'lateness_reason' => 'nullable|string|max:255',
        ], [
            'user_id.required' => 'Guru/staf wajib dipilih.',
            'date.required' => 'Tanggal wajib diisi.',
            'status.in' => 'Status presensi tidak valid.',
        ]);

        $isLeave = in_array($validated['status'], ['izin', 'sakit'], true);

        TeacherAttendance::updateOrCreate(
            [
                'user_id' => $validated['user_id'],
                'date' => $validated['date'],
            ],
            [
                'status' => $validated['status'],
                'clock_in' => $isLeave ? null : (!empty($validated['clock_in']) ? $validated['clock_in'] . ':00' : null),
                'clock_out' => $isLeave ? null : (!empty($validated['clock_out']) ? $validated['clock_out'] . ':00' : null),
                'lateness_reason' => !empty($validated['lateness_reason']) ? trim($validated['lateness_reason']) : null,
            ]
        );

        $teacherName = User::whereKey($validated['user_id'])->value('name') ?? 'Guru';
        ActivityLog::record(
            'Input Manual Presensi Guru',
            "Mencatat status presensi '{$validated['status']}' untuk {$teacherName} pada tanggal {$validated['date']}."
        );

        return redirect()->route('teacher_attendances.index')->with('success', "Data presensi {$teacherName} berhasil disimpan!");
    }

    public function destroy(TeacherAttendance $teacher_attendance)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $teacherName = $teacher_attendance->user?->name ?? 'Guru';
        $date = $teacher_attendance->date;
        $teacher_attendance->delete();

        ActivityLog::record('Hapus Presensi Guru', "Menghapus catatan presensi {$teacherName} tanggal {$date}.");

        return redirect()->back()->with('success', 'Catatan presensi guru berhasil dihapus!');
    }

    public function exportExcel(Request $request)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $startDate = $request->filled('start_date') ? (string) $request->start_date : now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->filled('end_date') ? (string) $request->end_date : now()->endOfMonth()->format('Y-m-d');
        $request->merge(['start_date' => $startDate, 'end_date' => $endDate]);

        $records = $this->buildFilteredQuery($request)->orderBy('date', 'desc')->orderBy('id', 'desc')->get();
        $filterLabel = $request->filled('user_id')
            ? (User::whereKey($request->user_id)->value('name') ?? 'Semua Guru')
            : 'Semua Guru & Staf';

        return Excel::download(
            new TeacherAttendanceExport($records, $startDate, $endDate, $filterLabel),
            "Rekap_Presensi_Guru_{$startDate}_sd_{$endDate}.xlsx"
        );
    }

    public function exportPdf(Request $request)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $startDate = $request->filled('start_date') ? (string) $request->start_date : now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->filled('end_date') ? (string) $request->end_date : now()->endOfMonth()->format('Y-m-d');
        $request->merge(['start_date' => $startDate, 'end_date' => $endDate]);

        $records = $this->buildFilteredQuery($request)->orderBy('date', 'desc')->orderBy('id', 'desc')->get();
        $filterLabel = $request->filled('user_id')
            ? (User::whereKey($request->user_id)->value('name') ?? 'Semua Guru')
            : 'Semua Guru & Staf';

        $pdf = Pdf::loadView('teacher_attendances.pdf', compact('records', 'startDate', 'endDate', 'filterLabel'));

        return $pdf->stream("Rekap_Presensi_Guru_{$startDate}_sd_{$endDate}.pdf");
    }

    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $angle * $earthRadius;
    }
}
