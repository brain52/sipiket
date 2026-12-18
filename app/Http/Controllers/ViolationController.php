<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\Violation;
use App\Models\ViolationCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ViolationController extends Controller
{
    public function index(Request $request)
    {
        $query = Violation::activeYear()
            ->with(['student.classRoom', 'handler', 'category'])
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

        $violations = $query->latest('date')->latest('id')->paginate(15)->withQueryString();

        return view('violations.index', compact('violations'));
    }

    public function create()
    {
        $students = Student::active()
            ->with('classRoom:id,name')
            ->orderBy('class_id', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'nis', 'name', 'class_id']);

        $categories = ViolationCategory::active()
            ->orderByRaw("CASE level WHEN 'Ringan' THEN 1 WHEN 'Sedang' THEN 2 WHEN 'Berat' THEN 3 ELSE 4 END")
            ->orderBy('name', 'asc')
            ->get();

        return view('violations.create', compact('students', 'categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('is_alumni', 0)],
            'violation_category_id' => ['nullable', Rule::exists('violation_categories', 'id')],
            'violation_type' => 'required|string|max:1000',
        ], [
            'student_id.required' => 'Siswa harus dipilih.',
            'student_id.exists' => 'Siswa yang dipilih tidak valid atau sudah alumni.',
            'violation_category_id.exists' => 'Kategori tata tertib yang dipilih tidak ditemukan.',
            'violation_type.required' => 'Bentuk pelanggaran harus diisi.',
            'violation_type.max' => 'Deskripsi pelanggaran maksimal 1000 karakter.',
        ]);

        $category = $request->filled('violation_category_id')
            ? ViolationCategory::find($request->violation_category_id)
            : null;

        $violation = Violation::create([
            'student_id' => $request->student_id,
            'violation_category_id' => $category?->id,
            'date' => now()->format('Y-m-d'),
            'violation_type' => trim($request->violation_type),
            'points' => $category ? (int) $category->points : 0,
            'handled_by' => auth()->id(),
            'is_archived' => false,
        ]);

        $student = Student::find($request->student_id);
        ActivityLog::record(
            'Tambah Pelanggaran',
            "Mencatat pelanggaran ({$violation->violation_type}) untuk siswa {$student?->name}."
        );

        return redirect()->route('violations.index')->with('success', 'Data pelanggaran berhasil dicatat ke dalam sistem!');
    }

    public function destroy(Violation $violation)
    {
        abort_if(!in_array(auth()->user()->role, ['admin', 'piket'], true), 403, 'Hanya Admin/Piket yang boleh menghapus pelanggaran!');

        $studentName = $violation->student?->name ?? 'Siswa';
        $date = $violation->date;
        $violation->delete();

        ActivityLog::record('Hapus Pelanggaran', "Menghapus catatan pelanggaran {$studentName} tanggal {$date}.");

        return redirect()->back()->with('success', 'Catatan pelanggaran berhasil dihapus!');
    }
}
