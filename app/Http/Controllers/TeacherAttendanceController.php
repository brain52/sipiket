<?php

namespace App\Http\Controllers;

use App\Models\TeacherAttendance;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TeacherAttendanceController extends Controller
{
    // 1. Menampilkan Rekap Absensi (Untuk Admin)
    public function index()
    {
        // Sesuaikan dengan role baru (Hanya Admin yang bisa lihat semua, Guru hanya bisa lihat miliknya)
        if (auth()->user()->role == 'admin') {
            $attendances = TeacherAttendance::with('user')->latest('date')->paginate(15);
        } else {
            $attendances = TeacherAttendance::with('user')->where('user_id', auth()->id())->latest('date')->paginate(15);
        }
                        
        return view('teacher_attendances.index', compact('attendances'));
    }

    // 2. Halaman Absen Mandiri (Untuk Guru/Staf login)
    public function create()
    {
        \Carbon\Carbon::setLocale('id');
        $now = Carbon::now();
        $today = $now->format('Y-m-d');
        
        // Cek apakah guru ini sudah absen hari ini?
        $attendance = TeacherAttendance::where('user_id', auth()->id())
                                       ->whereDate('date', $today)
                                       ->first();

        // Atur batas jam terlambat (Misal: 07:00 WIB)
        $timeLimit = Carbon::today()->setHour(7)->setMinute(0)->setSecond(0);
        $isLate = $now->greaterThan($timeLimit);

        return view('teacher_attendances.create', compact('attendance', 'now', 'isLate'));
    }

    // 3. Proses Simpan Absen (Clock In / Clock Out)
    public function store(Request $request)
    {
        // ========================================================
        // TAHAP 1: VALIDASI LOKASI GPS (Berlaku untuk Masuk & Pulang)
        // ========================================================
        
        // Ambil pengaturan sekolah (Jika tabel kosong, pakai default)
        $setting = \App\Models\Setting::first() ?? (object) [
            'school_lat' => '-6.2088',
            'school_lng' => '106.8456',
            'max_radius' => 100 // 100 meter
        ];

        // Cek kordinat dari form (Input Hidden)
        if (!$request->latitude || !$request->longitude) {
            return back()->with('error', 'Gagal melacak lokasi Anda. Pastikan GPS aktif dan diizinkan!');
        }

        // Hitung jarak (HP vs Sekolah)
        $distance = $this->calculateDistance(
            $request->latitude, 
            $request->longitude, 
            $setting->school_lat, 
            $setting->school_lng
        );

        // Tolak jika jarak lebih dari radius maksimal
        if ($distance > $setting->max_radius) {
            $jarakLebih = round($distance - $setting->max_radius);
            return back()->with('error', "Anda berada di luar jangkauan sekolah! Jarak Anda saat ini " . round($distance) . " meter (Lebih $jarakLebih meter dari batas maksimal).");
        }


        // ========================================================
        // TAHAP 2: PROSES ABSEN PULANG (CLOCK OUT)
        // ========================================================
        if ($request->tipe_absen == 'pulang') {
            $absen = TeacherAttendance::where('user_id', auth()->id())
                        ->whereDate('date', now()->format('Y-m-d'))
                        ->first();

            if ($absen) {
                // Update jam pulangnya
                $absen->update([
                    'clock_out' => now()->format('H:i:s')
                ]);
                
                return redirect()->route('teacher_attendances.create')->with('success', 'Berhasil melakukan absen pulang! Hati-hati di jalan.');
            }

            return redirect()->route('teacher_attendances.create')->with('error', 'Gagal absen pulang. Data absen masuk tidak ditemukan.');
        }


        // ========================================================
        // TAHAP 3: PROSES ABSEN MASUK (CLOCK IN)
        // ========================================================
        $now = Carbon::now();
        $timeLimit = Carbon::today()->setHour(7)->setMinute(0)->setSecond(0);
        $isLate = $now->greaterThan($timeLimit);

        // Jika dia terlambat, WAJIB isi alasan
        if ($isLate) {
            $request->validate([
                'lateness_reason' => 'required|string|max:255'
            ], [
                'lateness_reason.required' => 'Anda terlambat! Alasan keterlambatan wajib diisi.'
            ]);
        }

        // Simpan ke database
        TeacherAttendance::updateOrCreate(
            [
                'user_id' => auth()->id(),
                'date' => $now->format('Y-m-d')
            ],
            [
                'clock_in' => $now->format('H:i:s'),
                'status' => $isLate ? 'terlambat' : 'hadir',
                'lateness_reason' => $isLate ? $request->lateness_reason : null,
            ]
        );

        return redirect()->route('teacher_attendances.create')->with('success', 'Absensi Masuk berhasil dicatat!');
    }

    /**
     * Menghitung jarak antara 2 koordinat (dalam satuan meter)
     * Menggunakan Rumus Haversine
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // Radius bumi dalam satuan meter

        // Konversi derajat ke radian
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        
        // Kembalikan hasil dalam satuan meter
        return $angle * $earthRadius;
    }
}