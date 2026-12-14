<?php

namespace App\Http\Controllers;

use App\Models\Violation;
use App\Models\Student;
use Illuminate\Http\Request;

class ViolationController extends Controller
{
    public function create() 
    {
        // Mengurutkan siswa berdasarkan kelas dan nama agar lebih mudah dicari
        $students = Student::with('classRoom')
            ->orderBy('class_id', 'asc')
            ->orderBy('name', 'asc')
            ->get();
            
        return view('violations.create', compact('students'));
    }

    public function store(Request $request) 
    {
        // 1. Validasi Input
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'violation_type' => 'required|string|max:1000', 
        ], [
            'student_id.required' => 'Siswa harus dipilih.',
            'violation_type.required' => 'Bentuk pelanggaran harus diisi.'
        ]);

        // 2. Simpan Data Pelanggaran
        Violation::create([
            'student_id' => $request->student_id,
            'date' => now()->format('Y-m-d'),
            'violation_type' => $request->violation_type, 
            'handled_by' => auth()->id(),
        ]);

        // 3. Catat ke Log Aktivitas (Sistem Riwayat)
        $student = Student::find($request->student_id);
        
        \App\Models\ActivityLog::record(
            'Tambah Pelanggaran',
            "Mencatat pelanggaran ({$request->violation_type}) untuk siswa {$student->name}."
        );

        // 4. Kembali ke Dashboard dengan Pesan Sukses
        return redirect()->route('dashboard')->with('success', 'Data pelanggaran berhasil dicatat ke dalam sistem!');
    }
}