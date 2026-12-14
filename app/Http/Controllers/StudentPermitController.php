<?php

namespace App\Http\Controllers;

use App\Models\StudentPermit;
use App\Models\Student;
use Illuminate\Http\Request;
use Carbon\Carbon;

class StudentPermitController extends Controller
{
    // Menampilkan halaman riwayat izin
    public function index()
    {
        $permits = StudentPermit::with(['student.classRoom', 'handler'])
                    ->latest()
                    ->paginate(15);
                    
        return view('student_permits.index', compact('permits'));
    }

    // Menampilkan form tambah izin
    public function create()
    {
        // Ambil semua data siswa beserta kelasnya untuk ditaruh di dropdown (pilihan)
        $students = Student::with('classRoom')->orderBy('name', 'asc')->get();
        return view('student_permits.create', compact('students'));
    }

    // Memproses penyimpanan izin ke database
    public function store(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'type' => 'required|in:keluar_sebentar,pulang_cepat',
            'reason' => 'required|string|max:255',
            'leave_time' => 'required',
        ]);

        StudentPermit::create([
            'student_id' => $request->student_id,
            'type' => $request->type,
            'reason' => $request->reason,
            'leave_time' => $request->leave_time,
            // Jika statusnya pulang_cepat, kosongkan jam kembalinya (null)
            'return_time' => $request->type == 'keluar_sebentar' ? $request->return_time : null,
            'handler_id' => auth()->id(), // Mencatat siapa guru piketnya
        ]);

        return redirect()->route('student_permits.index')->with('success', 'Surat Izin berhasil dibuat!');
    }

    // Fitur Cetak Surat Izin untuk Satpam/Guru Kelas
    public function print($id)
    {
        $permit = StudentPermit::with(['student.classRoom', 'handler'])->findOrFail($id);
        return view('student_permits.print', compact('permit'));
    }
}