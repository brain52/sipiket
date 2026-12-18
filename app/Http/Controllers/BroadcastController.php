<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\ClassRoom;
use Carbon\Carbon;

class BroadcastController extends Controller
{
    public function index()
    {
        Carbon::setLocale('id');
        $hari = Carbon::now()->translatedFormat('l');
        $tanggal = Carbon::now()->translatedFormat('d F Y');
        $today = Carbon::today()->format('Y-m-d');

        $classes = ClassRoom::orderByRaw("CASE level WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('name', 'asc')
            ->get();

        // Hanya tarik ketidakhadiran yang tanggal absensinya tepat HARI INI dan siswa aktif (bukan alumni)
        $absencesToday = Absence::activeYear()
            ->with('student')
            ->whereDate('date', $today)
            ->whereHas('student', fn ($q) => $q->where('is_alumni', false))
            ->get()
            ->groupBy(fn ($a) => $a->student?->class_id);

        $text = "Selamat Pagi bp/ibu yang mengajar di kelas. Mohon info absensi siswa pada hari {$hari}, tanggal {$tanggal} Jam 1- 4.\n\n";

        foreach ($classes as $kelas) {
            $text .= 'Kelas ' . $kelas->name . '  : ';
            $classAbsences = $absencesToday->get($kelas->id, collect());

            if ($classAbsences->isNotEmpty()) {
                $daftarSiswaAbsen = $classAbsences->map(function ($absen) {
                    $keterangan = $absen->status ?? 'Tidak Masuk';
                    return $absen->student->name . ' (' . $keterangan . ')';
                })->all();

                $text .= implode(', ', $daftarSiswaAbsen) . "\n";
            } else {
                $text .= "Nihil\n";
            }
        }

        $text .= "\nAtas perhatiannya sy ucapkan trimakasih.";

        return view('broadcast.index', compact('text'));
    }
}
