<?php

namespace App\Http\Controllers;

use App\Models\ClassRoom;
use App\Models\Student;

class WaliKelasController extends Controller
{
    public function index()
    {
        $kelas = ClassRoom::where('user_id', auth()->id())->first();

        abort_if(!$kelas, 403, 'Akses Ditolak! Anda belum ditugaskan sebagai Wali Kelas.');

        $students = Student::active()
            ->withCount([
                'latenesses' => fn ($q) => $q->where('is_archived', false),
                'violations' => fn ($q) => $q->where('is_archived', false),
                'absences' => fn ($q) => $q->where('is_archived', false),
            ])
            ->withSum([
                'violations as violation_points_sum' => fn ($q) => $q->where('is_archived', false),
            ], 'points')
            ->where('class_id', $kelas->id)
            ->orderBy('name', 'asc')
            ->get();

        return view('walikelas.index', compact('kelas', 'students'));
    }
}
