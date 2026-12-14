<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\Lateness;
use App\Models\Violation;
use App\Models\Absence; 
use App\Models\StudentPermit; // Model Baru
use App\Models\TeacherAttendance; // Model Baru
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Data Statistik Atas (Hanya hitung yang belum di-arsip)
        $stats = [
            'total_students' => Student::count(),
            'lateness_today' => Lateness::where('is_archived', 0)->whereDate('date', Carbon::today())->count(),
            'violation_today' => Violation::where('is_archived', 0)->whereDate('date', Carbon::today())->count(),
            'absence_today' => Absence::where('is_archived', 0)->whereDate('date', Carbon::today())->count(),
        ];

        // 1.5 DATA STATISTIK BARU (Izin Keluar & Absen Guru)
        $siswaIzin = StudentPermit::whereDate('created_at', Carbon::today())->count();
        $guruHadir = TeacherAttendance::whereDate('date', Carbon::today())->count();
        $guruTelat = TeacherAttendance::whereDate('date', Carbon::today())->where('status', 'terlambat')->count();

        // 2. Data Tabel Bawah (Riwayat Terbaru - Hanya yang belum di-arsip)
        $recent_latenesses = Lateness::where('is_archived', 0)->with(['student.classRoom', 'handler'])->latest()->take(5)->get();
        $recent_violations = Violation::where('is_archived', 0)->with(['student.classRoom', 'handler'])->latest()->take(5)->get();

        // 3. Data Grafik 7 Hari Terakhir
        $labels = [];
        $latenessData = [];
        $violationData = [];
        $absenceData = []; 

        for ($i = 6; $i >= 0; $i--) {
            $dateStr = date('Y-m-d', strtotime("-$i days"));
            $labels[] = date('d M', strtotime($dateStr)); 
            
            $latenessData[] = Lateness::where('is_archived', 0)->whereDate('date', $dateStr)->count(); 
            $violationData[] = Violation::where('is_archived', 0)->whereDate('date', $dateStr)->count();
            $absenceData[] = Absence::where('is_archived', 0)->whereDate('date', $dateStr)->count();
        } 

        // 4. Data Top 5 Terlambat
        $topLatenesses = Student::withCount(['latenesses' => function($query) {
                $query->where('is_archived', 0);
            }])
            ->whereHas('latenesses', function($query) {
                $query->where('is_archived', 0);
            })
            ->orderByDesc('latenesses_count')
            ->limit(5)
            ->get();

        // 5. Data Top 5 Pelanggaran
        $topViolations = Student::withCount(['violations' => function($query) {
                $query->where('is_archived', 0);
            }])
            ->whereHas('violations', function($query) {
                $query->where('is_archived', 0);
            })
            ->orderByDesc('violations_count')
            ->limit(5)
            ->get();

        // 6. Data Top 5 Tidak Masuk (Absensi)
        $topAbsences = Student::withCount(['absences' => function($query) {
                $query->where('is_archived', 0);
            }])
            ->whereHas('absences', function($query) {
                $query->where('is_archived', 0);
            })
            ->orderByDesc('absences_count')
            ->limit(5)
            ->get();

        // 7. LEMPAR SEMUA DATA KE VIEW
        return view('dashboard', compact(
            'stats', 
            'siswaIzin', 'guruHadir', 'guruTelat', // Variabel Baru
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