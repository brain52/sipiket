<?php

namespace App\Http\Controllers;

use App\Exports\StudentsTemplateExport;
use App\Imports\StudentsImport;
use App\Models\ActivityLog;
use App\Models\ClassRoom;
use App\Models\Setting;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->get('status', 'aktif');
        $classFilter = $request->get('class_id', '');

        $query = Student::with('classRoom');

        if ($statusFilter === 'alumni') {
            $query->alumni();
        } elseif ($statusFilter !== 'semua') {
            $statusFilter = 'aktif';
            $query->active();
        }

        if ($classFilter !== '' && $classFilter !== 'semua') {
            $query->where('class_id', $classFilter);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('nis', 'like', '%' . $search . '%');
            });
        }

        $students = $query->orderBy('is_alumni', 'asc')
            ->orderBy('class_id', 'asc')
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(10)
            ->withQueryString();

        $classRooms = ClassRoom::orderBy('level')->orderBy('name')->get(['id', 'name']);

        return view('students.index', compact('students', 'classRooms', 'statusFilter', 'classFilter'));
    }

    public function create()
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Maaf, Anda tidak memiliki akses untuk menambah data!');

        $classRooms = ClassRoom::orderBy('level')->orderBy('name')->get();
        return view('students.create', compact('classRooms'));
    }

    public function store(Request $request)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $request->validate([
            'nis' => 'required|string|max:20|unique:students,nis',
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'parent_phone' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'class_room_id' => 'required|exists:classes,id',
        ], [
            'nis.required' => 'NIS wajib diisi!',
            'nis.max' => 'NIS maksimal 20 karakter.',
            'nis.unique' => 'Maaf, NIS tersebut sudah terdaftar di sistem kami.',
            'name.required' => 'Nama lengkap tidak boleh kosong!',
            'gender.required' => 'Silakan pilih jenis kelamin terlebih dahulu.',
            'parent_phone.regex' => 'Format nomor WhatsApp orang tua tidak valid (gunakan angka, minimal 8 digit).',
            'class_room_id.required' => 'Kelas siswa belum dipilih!',
            'class_room_id.exists' => 'Kelas yang dipilih tidak valid!',
        ]);

        $student = Student::create([
            'nis' => trim($request->nis),
            'name' => trim($request->name),
            'gender' => $request->gender,
            'parent_phone' => $request->filled('parent_phone') ? trim($request->parent_phone) : null,
            'class_id' => $request->class_room_id,
            'is_alumni' => false,
        ]);

        ActivityLog::record('Tambah Siswa', "Menambahkan siswa baru bernama {$student->name} (NIS: {$student->nis}).");

        return redirect()->route('students.index')->with('success', 'Data siswa berhasil ditambahkan!');
    }

    public function show(Request $request, Student $student)
    {
        $defaultScope = $student->is_alumni ? 'semua' : 'aktif';
        $historyScope = $request->get('scope', $defaultScope) === 'semua' ? 'semua' : 'aktif';

        $periodConstraint = function ($q) use ($historyScope) {
            if ($historyScope === 'aktif') {
                $q->where('is_archived', false);
            }
        };

        $student->load([
            'classRoom',
            'latenesses' => fn ($q) => $q->when($historyScope === 'aktif', fn ($sq) => $sq->where('is_archived', false))->with('handler')->latest('date'),
            'violations' => fn ($q) => $q->when($historyScope === 'aktif', fn ($sq) => $sq->where('is_archived', false))->with(['handler', 'category'])->latest('date'),
            'absences' => fn ($q) => $q->when($historyScope === 'aktif', fn ($sq) => $sq->where('is_archived', false))->with('handler')->latest('date'),
            'studentPermits' => fn ($q) => $q->when($historyScope === 'aktif', fn ($sq) => $sq->where('is_archived', false))->with('handler')->latest(),
        ]);

        $student->loadCount([
            'latenesses' => $periodConstraint,
            'violations' => $periodConstraint,
            'absences' => $periodConstraint,
        ]);

        $totalViolationPoints = (int) $student->violations->sum('points');
        $sanctionStatus = Setting::evaluateSanction($totalViolationPoints);

        return view('students.show', compact('student', 'historyScope', 'totalViolationPoints', 'sanctionStatus'));
    }

    public function edit(Student $student)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Maaf, Anda tidak memiliki akses untuk mengedit data!');

        $classRooms = ClassRoom::orderBy('level')->orderBy('name')->get();
        return view('students.edit', compact('student', 'classRooms'));
    }

    public function update(Request $request, Student $student)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $request->validate([
            'nis' => 'required|string|max:20|unique:students,nis,' . $student->id,
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'parent_phone' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'class_room_id' => 'required|exists:classes,id',
            'is_alumni' => 'nullable|boolean',
        ], [
            'nis.required' => 'NIS wajib diisi!',
            'nis.max' => 'NIS maksimal 20 karakter.',
            'nis.unique' => 'Maaf, NIS tersebut sudah dipakai oleh siswa lain.',
            'name.required' => 'Nama lengkap tidak boleh kosong!',
            'gender.required' => 'Silakan pilih jenis kelamin terlebih dahulu.',
            'parent_phone.regex' => 'Format nomor WhatsApp orang tua tidak valid (gunakan angka, minimal 8 digit).',
            'class_room_id.required' => 'Kelas siswa belum dipilih!',
            'class_room_id.exists' => 'Kelas yang dipilih tidak valid!',
        ]);

        $student->update([
            'nis' => trim($request->nis),
            'name' => trim($request->name),
            'gender' => $request->gender,
            'parent_phone' => $request->filled('parent_phone') ? trim($request->parent_phone) : null,
            'class_id' => $request->class_room_id,
            'is_alumni' => $request->boolean('is_alumni', $student->is_alumni),
        ]);

        ActivityLog::record('Edit Siswa', "Memperbarui data siswa {$student->name} (NIS: {$student->nis}).");

        return redirect()->route('students.index')->with('success', 'Data siswa berhasil diperbarui!');
    }

    public function destroy(Student $student)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak! Anda tidak bisa menghapus data.');

        $name = $student->name;
        $nis = $student->nis;
        $student->delete();

        ActivityLog::record('Hapus Siswa', "Menghapus data siswa {$name} (NIS: {$nis}).");

        return redirect()->route('students.index')->with('success', 'Data siswa berhasil dihapus!');
    }

    public function exportPdf(Request $request, $id)
    {
        $student = Student::findOrFail($id);
        $defaultScope = $student->is_alumni ? 'semua' : 'aktif';
        $historyScope = $request->get('scope', $defaultScope) === 'semua' ? 'semua' : 'aktif';

        $student->load([
            'classRoom',
            'latenesses' => fn ($q) => $q->when($historyScope === 'aktif', fn ($sq) => $sq->where('is_archived', false))->with('handler')->latest('date'),
            'absences' => fn ($q) => $q->when($historyScope === 'aktif', fn ($sq) => $sq->where('is_archived', false))->with('handler')->latest('date'),
            'violations' => fn ($q) => $q->when($historyScope === 'aktif', fn ($sq) => $sq->where('is_archived', false))->with(['handler', 'category'])->latest('date'),
            'studentPermits' => fn ($q) => $q->when($historyScope === 'aktif', fn ($sq) => $sq->where('is_archived', false))->with('handler')->latest(),
        ]);

        $totalViolationPoints = (int) $student->violations->sum('points');
        $sanctionStatus = Setting::evaluateSanction($totalViolationPoints);

        $pdf = Pdf::loadView('students.pdf', compact('student', 'historyScope', 'totalViolationPoints', 'sanctionStatus'));

        return $pdf->stream('Profil_Kedisiplinan_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $student->name) . '.pdf');
    }

    public function printCards(Request $request)
    {
        $query = Student::active()->with('classRoom:id,name,major');

        if ($request->filled('student_id')) {
            $query->whereKey($request->student_id);
        } else {
            if ($request->filled('class_id') && $request->class_id !== 'semua') {
                $query->where('class_id', $request->class_id);
            }
            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                        ->orWhere('nis', 'like', '%' . $search . '%');
                });
            }
        }

        $students = $query->orderBy('class_id', 'asc')->orderBy('name', 'asc')->get();
        $classRooms = ClassRoom::orderByRaw("CASE level WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'major']);

        return view('students.cards', compact('students', 'classRooms'));
    }

    public function downloadTemplate()
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        return Excel::download(new StudentsTemplateExport(), 'Template_Import_Siswa_SiPiket.xlsx');
    }

    public function import(Request $request)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ], [
            'file.required' => 'Silakan pilih file Excel terlebih dahulu.',
            'file.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        try {
            DB::transaction(function () use ($request) {
                Excel::import(new StudentsImport, $request->file('file'));
            });

            ActivityLog::record('Import Siswa', 'Mengimport data siswa secara massal melalui file Excel.');

            return redirect()->route('students.index')->with('success', 'Data siswa berhasil diimport secara massal!');
        } catch (ExcelValidationException $e) {
            $failures = $e->failures();
            $errorMessages = [];
            foreach (array_slice($failures, 0, 5) as $failure) {
                $errorMessages[] = 'Baris ' . $failure->row() . ': ' . implode(', ', $failure->errors());
            }

            return redirect()->route('students.index')->with('error', 'Gagal import Excel: ' . implode(' | ', $errorMessages));
        } catch (\Throwable $e) {
            Log::error('Gagal import Excel siswa: ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->route('students.index')->with('error', 'Gagal mengimport data! Silakan unduh Template Excel resmi dan pastikan header kolom adalah: nis, nama, nama_kelas, gender.');
        }
    }
}
