<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\StudentPermit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentPermitController extends Controller
{
    public function index()
    {
        $permits = StudentPermit::activeYear()
            ->with(['student.classRoom', 'handler'])
            ->latest()
            ->paginate(15);

        return view('student_permits.index', compact('permits'));
    }

    public function create()
    {
        $students = Student::active()
            ->with('classRoom:id,name')
            ->orderBy('class_id', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'nis', 'name', 'class_id']);

        return view('student_permits.create', compact('students'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('is_alumni', 0)],
            'type' => 'required|in:keluar_sebentar,pulang_cepat',
            'reason' => 'required|string|max:255',
            'leave_time' => 'required|date_format:H:i',
            'return_time' => 'nullable|date_format:H:i',
        ], [
            'student_id.required' => 'Siswa wajib dipilih.',
            'student_id.exists' => 'Siswa tidak ditemukan atau sudah berstatus alumni.',
            'type.required' => 'Jenis izin wajib dipilih.',
            'reason.required' => 'Alasan izin wajib diisi.',
            'leave_time.required' => 'Jam keluar wajib diisi.',
            'leave_time.date_format' => 'Format jam keluar tidak valid (HH:MM).',
            'return_time.date_format' => 'Format jam kembali tidak valid (HH:MM).',
        ]);

        $permit = StudentPermit::create([
            'student_id' => $request->student_id,
            'type' => $request->type,
            'reason' => trim($request->reason),
            'leave_time' => $request->leave_time,
            'return_time' => $request->type === 'keluar_sebentar' ? ($request->return_time ?: null) : null,
            'handler_id' => auth()->id(),
            'is_archived' => false,
        ]);

        $student = Student::find($request->student_id);
        $jenisLabel = $permit->type === 'pulang_cepat' ? 'Pulang Cepat' : 'Keluar Sebentar';
        ActivityLog::record('Buat Surat Izin', "Menerbitkan surat izin {$jenisLabel} untuk siswa {$student?->name}.");

        return redirect()->route('student_permits.index')
            ->with('success', 'Surat Izin berhasil dibuat! Silakan klik tombol Cetak untuk mencetak slip izin.')
            ->with('highlight_id', $permit->id);
    }

    public function markReturned(StudentPermit $student_permit)
    {
        if ($student_permit->type !== 'keluar_sebentar') {
            return redirect()->back()->with('error', 'Izin Pulang Cepat tidak memerlukan pencatatan jam kembali.');
        }

        $student_permit->update([
            'return_time' => now()->format('H:i'),
        ]);

        ActivityLog::record(
            'Konfirmasi Kembali Izin',
            "Mencatat kepulangan siswa {$student_permit->student?->name} kembali ke sekolah pada {$student_permit->return_time}."
        );

        return redirect()->back()->with('success', 'Jam kembali siswa berhasil dicatat!');
    }

    public function print($id)
    {
        $permit = StudentPermit::with(['student.classRoom', 'handler'])->findOrFail($id);
        return view('student_permits.print', compact('permit'));
    }

    public function destroy(StudentPermit $student_permit)
    {
        abort_if(!in_array(auth()->user()->role, ['admin', 'piket'], true), 403, 'Akses Ditolak!');

        $studentName = $student_permit->student?->name ?? 'Siswa';
        $student_permit->delete();

        ActivityLog::record('Hapus Surat Izin', "Menghapus surat izin keluar/pulang untuk siswa {$studentName}.");

        return redirect()->back()->with('success', 'Data surat izin berhasil dihapus!');
    }
}
