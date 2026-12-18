<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Lateness;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LatenessController extends Controller
{
    public function index(Request $request)
    {
        $query = Lateness::activeYear()
            ->with(['student.classRoom', 'handler'])
            ->whereHas('student', fn ($q) => $q->where('is_alumni', false));

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('nis', 'like', '%' . $search . '%');
            });
        }

        $latenesses = $query->latest('date')->latest('id')->paginate(15)->withQueryString();

        return view('latenesses.index', compact('latenesses'));
    }

    public function create()
    {
        $students = Student::active()
            ->with('classRoom:id,name')
            ->orderBy('class_id', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'nis', 'name', 'class_id']);

        return view('latenesses.create', compact('students'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('is_alumni', 0)],
            'reason' => 'required|string|max:500',
        ], [
            'student_id.required' => 'Siswa wajib dipilih.',
            'student_id.exists' => 'Siswa yang dipilih tidak ditemukan atau sudah berstatus alumni.',
            'reason.required' => 'Alasan keterlambatan wajib diisi.',
        ]);

        $lateness = Lateness::create([
            'student_id' => $request->student_id,
            'time_in' => now()->format('H:i'),
            'date' => now()->format('Y-m-d'),
            'reason' => trim($request->reason),
            'handled_by' => auth()->id(),
            'is_archived' => false,
        ]);

        $student = Student::find($request->student_id);
        ActivityLog::record(
            'Tambah Keterlambatan',
            "Mencatat keterlambatan untuk siswa {$student?->name} (Alasan: {$lateness->reason})."
        );

        return redirect()->route('latenesses.index')
            ->with('success', 'Data keterlambatan tersimpan! Silakan klik tombol Cetak Surat jika diperlukan.')
            ->with('highlight_id', $lateness->id);
    }

    public function print($id)
    {
        $lateness = Lateness::with(['student.classRoom', 'handler'])->findOrFail($id);

        ActivityLog::record(
            'Cetak Surat Dispensasi',
            "Mencetak surat dispensasi keterlambatan untuk siswa {$lateness->student?->name}."
        );

        $pdf = Pdf::loadView('latenesses.pdf', compact('lateness'));

        return $pdf->stream('Surat_Dispensasi_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $lateness->student?->name ?? 'Siswa') . '.pdf');
    }

    public function destroy(Lateness $lateness)
    {
        abort_if(!in_array(auth()->user()->role, ['admin', 'piket'], true), 403, 'Akses Ditolak!');

        $studentName = $lateness->student?->name ?? 'Siswa';
        $date = $lateness->date;
        $lateness->delete();

        ActivityLog::record('Hapus Keterlambatan', "Menghapus catatan keterlambatan {$studentName} tanggal {$date}.");

        return redirect()->back()->with('success', 'Catatan keterlambatan berhasil dihapus!');
    }
}
