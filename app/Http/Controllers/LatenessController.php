<?php

namespace App\Http\Controllers;

use App\Models\Lateness;
use App\Models\Student;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf; // <-- Wajib panggil ini di atas

class LatenessController extends Controller
{
    public function create() {
        $students = Student::all();
        return view('latenesses.create', compact('students'));
    }

    public function store(Request $request) {
        $request->validate(['student_id' => 'required', 'reason' => 'required']);

        Lateness::create([
            'student_id' => $request->student_id,
            'time_in' => now()->format('H:i'),
            'date' => now()->format('Y-m-d'),
            'reason' => $request->reason,
            'handled_by' => auth()->id(),
        ]);

        // ----------------------------------------------------
        // KODE BARU: Catat ke Log Aktivitas (Tambah Keterlambatan)
        // ----------------------------------------------------
        $student = Student::find($request->student_id);
        \App\Models\ActivityLog::record(
            'Tambah Keterlambatan',
            "Mencatat keterlambatan untuk siswa {$student->name} (Alasan: {$request->reason})."
        );
        // ----------------------------------------------------

        return redirect()->route('dashboard')->with('success', 'Data keterlambatan tersimpan!');
    }

    public function print($id) {
        // Ambil data keterlambatan berdasarkan ID beserta relasi siswa, kelas, dan user pembawa
        $lateness = Lateness::with(['student.classRoom', 'handler'])->findOrFail($id);

        // ----------------------------------------------------
        // KODE BARU: Catat ke Log Aktivitas (Cetak Surat)
        // ----------------------------------------------------
        \App\Models\ActivityLog::record(
            'Cetak Surat Dispensasi',
            "Mencetak surat dispensasi keterlambatan untuk siswa {$lateness->student->name}."
        );
        // ----------------------------------------------------

        // Render struktur html menjadi PDF kustom
        $pdf = Pdf::loadView('latenesses.pdf', compact('lateness'));
        
        // Stream akan langsung membuka file PDF di tab baru browser untuk siap di-print
        return $pdf->stream('Surat_Dispensasi_' . $lateness->student->name . '.pdf');
    }
}