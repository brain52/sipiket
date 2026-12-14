<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ClassRoom; 
use App\Models\Absence; 
use App\Models\Student; 

class BroadcastController extends Controller
{
    public function index()
    {
        // 1. Atur waktu
        \Carbon\Carbon::setLocale('id');
        $hari = \Carbon\Carbon::now()->translatedFormat('l'); 
        $tanggal = \Carbon\Carbon::now()->translatedFormat('d F Y'); 
        $today = date('Y-m-d'); 

        // 2. Ambil data master Kelas
        $classes = \App\Models\ClassRoom::orderBy('name', 'asc')->get();

        // 3. Ambil absen HARI INI dan LANGSUNG bawa data siswanya
        $absencesToday = \App\Models\Absence::with('student')
            ->whereDate('date', $today)
            ->orWhereDate('created_at', $today)
            ->get();

        // 4. Rangkai teks
        $text = "Selamat Pagi bp/ibu yang mengajar di kelas. Mohon info absensi siswa pada hari $hari, tanggal $tanggal Jam 1- 4.\n\n";
        
        foreach ($classes as $kelas) {
            $text .= "Kelas " . $kelas->name . "  : ";
            
            $daftarSiswaAbsen = []; 

            // Putar data absen, cari yang ID kelas siswanya COCOK
            foreach ($absencesToday as $absen) {
                if ($absen->student && $absen->student->class_id == $kelas->id) {
                    $keterangan = $absen->status ?? 'Tidak Masuk'; 
                    $daftarSiswaAbsen[] = $absen->student->name . " (" . $keterangan . ")";
                }
            }

            // Gabungkan nama siswa jadi satu baris
            if (count($daftarSiswaAbsen) > 0) {
                $text .= implode(', ', $daftarSiswaAbsen) . "\n";
            } else {
                // LOGIKA NIHIL DITAMBAHKAN DI SINI
                $text .= "Nihil\n"; 
            }
        }
        
        $text .= "\nAtas perhatiannya sy ucapkan trimakasih.";

        return view('broadcast.index', compact('text'));
    }
}