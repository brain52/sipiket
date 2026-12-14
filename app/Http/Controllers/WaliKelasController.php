<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use Illuminate\Support\Facades\DB; // Tambahkan ini

class WaliKelasController extends Controller
{
    public function index()
    {
        // 1. Cari kelas langsung ke tabel 'classes'
        $kelas = DB::table('classes')->where('user_id', auth()->id())->first();

        // Jika dia bukan wali kelas, tolak aksesnya
        abort_if(!$kelas, 403, 'Akses Ditolak! Anda belum ditugaskan sebagai Wali Kelas.');

        // 2. Tarik data siswa di kelas tersebut beserta total poin pelanggannya
        $students = Student::withCount(['latenesses', 'violations', 'absences'])
                           ->where('class_id', $kelas->id)
                           ->orderBy('name', 'asc')
                           ->get();

        return view('walikelas.index', compact('kelas', 'students'));
    }
}