<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\Absence;
use Illuminate\Support\Facades\Storage;

class PjjAttendanceController extends Controller
{
    // Menampilkan halaman form kamera
    public function showForm()
    {
        return view('pjj.index');
    }

    // Memproses data absen
    public function submit(Request $request)
    {
        // 1. Validasi Input
        $request->validate([
            'nis' => 'required',
            'pin' => 'required',
            'foto_selfie' => 'required'
        ]);

        // 2. CEK PIN (Contoh: PIN yang valid saat ini adalah '123456' dari database/cache)
        // Nanti Anda bisa buat tabel khusus untuk mengelola PIN dinamis dari guru
        $pinValid = '123456'; 
        if ($request->pin !== $pinValid) {
            return back()->with('error', 'PIN Salah atau Waktu Habis!');
        }

        // 3. Cari Data Siswa berdasarkan NIS
        $siswa = Student::where('nis', $request->nis)->first();
        if (!$siswa) {
            return back()->with('error', 'Siswa dengan NIS tersebut tidak ditemukan!');
        }

        // 4. Proses Upload Foto Selfie dari Base64
        $image_parts = explode(";base64,", $request->foto_selfie);
        $image_type_aux = explode("image/", $image_parts[0]);
        $image_type = $image_type_aux[1]; // dapet tipe file (png)
        $image_base64 = base64_decode($image_parts[1]); // konversi balik ke file
        
        // Buat nama file unik (Contoh: selfie_102938_20260911_1300.png)
        $fileName = 'selfie_' . $siswa->nis . '_' . date('Ymd_Hi') . '.png';
        
        // Simpan file ke folder storage (storage/app/public/selfies/)
        Storage::disk('public')->put('selfies/' . $fileName, $image_base64);

        // 5. Simpan ke Database
        Absence::create([
            'student_id' => $siswa->id,
            'user_id' => 1, // <--- TAMBAHKAN BARIS INI (Anggap ID 1 adalah Sistem/Admin Utama)
            'date' => date('Y-m-d'),
            'status' => 'Hadir',
            'notes' => 'Hadir via PJJ (Zoom)',
            'photo_evidence' => $fileName 
        ]);

        return back()->with('success', 'Absen Berhasil! Selamat mengikuti pelajaran.');
    }
}