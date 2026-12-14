<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\ClassRoom;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Imports\StudentsImport;
use Maatwebsite\Excel\Facades\Excel;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        
        // Mulai membuat query dasar beserta relasi kelasnya
        $query = Student::with('classRoom');

        // 1. FILTER BERDASARKAN JABATAN (ROLE)
        if ($user->role == 'walikelas') {
            // Cari kelas yang dipegang oleh wali kelas ini
            $kelas = ClassRoom::where('user_id', $user->id)->first();
            
            if ($kelas) {
                $query->where('class_id', $kelas->id); // Hanya tampilkan siswa di kelasnya
            } else {
                $query->where('id', 0); // Jika dia belum diberi kelas, tampilkan kosong
            }
        }
        // Catatan: Jika yang login Admin atau Guru Piket, query tidak difilter (tampil semua)

        // 2. FITUR PENCARIAN (Aman & Tidak Bocor)
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            // Harus dibungkus function($q) agar orWhere tidak merusak filter wali kelas di atas
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('nis', 'like', '%' . $search . '%');
            });
        }

        // 3. PENGURUTAN & PAGINATION (Mencegah Ilusi Data Ganda)
        $students = $query->orderBy('class_id', 'asc')
                          ->orderBy('name', 'asc')
                          ->orderBy('id', 'asc') // Kunci rahasia anti data ganda
                          ->paginate(10);
        
        // Mempertahankan teks pencarian di URL saat pindah halaman
        $students->appends($request->all());

        return view('students.index', compact('students'));
    }

    public function create()
    {
        // BODYGUARD: Cek apakah dia Admin?
        abort_if(auth()->user()->role != 'admin', 403, 'Maaf, Anda tidak memiliki akses untuk menambah data!');

        $classRooms = ClassRoom::all();
        return view('students.create', compact('classRooms'));
    }

    public function store(Request $request)
    {
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        $messages = [
            'nis.required' => 'NIS wajib diisi!',
            'nis.unique' => 'Maaf, NIS tersebut sudah terdaftar di sistem kami.',
            'name.required' => 'Nama lengkap tidak boleh kosong!',
            'gender.required' => 'Silakan pilih jenis kelamin terlebih dahulu.',
            'class_room_id.required' => 'Kelas siswa belum dipilih!'
        ];

        $request->validate([
            'nis' => 'required|unique:students,nis',
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'class_room_id' => 'required'
        ], [], $messages);

        $student = Student::create([
            'nis' => $request->nis,
            'name' => $request->name,
            'gender' => $request->gender,
            'class_id' => $request->class_room_id,
        ]);

        // KODE BARU: Catat ke Log Aktivitas
        \App\Models\ActivityLog::record('Tambah Siswa', "Menambahkan siswa baru bernama {$student->name} (NIS: {$student->nis}).");

        return redirect()->route('students.index')->with('success', 'Data siswa berhasil ditambahkan!');
    }

    public function show(Student $student)
    {
        // 1. Ambil data kelas dan semua riwayat (Keterlambatan, Pelanggaran, Absensi)
        $student->load([
            'classRoom', 
            'latenesses.handler', 
            'violations.handler', 
            'absences.handler'
        ]);

        // 2. Hitung total masing-masing kasus
        $student->loadCount(['latenesses', 'violations', 'absences']);

        // 3. Tampilkan ke halaman profil
        return view('students.show', compact('student'));
    }

    public function edit(Student $student)
    {
        abort_if(auth()->user()->role != 'admin', 403, 'Maaf, Anda tidak memiliki akses untuk mengedit data!');

        $classRooms = ClassRoom::all();
        return view('students.edit', compact('student', 'classRooms'));
    }

    public function update(Request $request, Student $student)
    {
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        $messages = [
            'nis.required' => 'NIS wajib diisi!',
            'nis.unique' => 'Maaf, NIS tersebut sudah dipakai oleh siswa lain.',
            'name.required' => 'Nama lengkap tidak boleh kosong!',
            'gender.required' => 'Silakan pilih jenis kelamin terlebih dahulu.',
            'class_room_id.required' => 'Kelas siswa belum dipilih!'
        ];

        $request->validate([
            'nis' => 'required|unique:students,nis,' . $student->id,
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'class_room_id' => 'required'
        ], [], $messages);

        $student->update([
            'nis' => $request->nis,
            'name' => $request->name,
            'gender' => $request->gender,
            'class_id' => $request->class_room_id,
        ]);

        return redirect()->route('students.index')->with('success', 'Data siswa berhasil diperbarui!');
    }

    public function destroy(Student $student)
    {
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak! Anda tidak bisa menghapus data.');

        $student->delete();
        return redirect()->route('students.index')->with('success', 'Data siswa berhasil dihapus!');
    }
    public function exportPdf($id)
    {
        // 1. Cari data siswa beserta relasi riwayatnya
        $student = \App\Models\Student::with(['latenesses', 'absences', 'violations', 'studentPermits', 'classRoom'])->findOrFail($id);

        // 2. Load tampilan ke dalam PDF (kita akan buat view-nya di langkah selanjutnya jika Anda mau)
        // Sementara kita pakai cara instan agar bisa langsung di-download
        $pdf = Pdf::loadView('students.pdf', compact('student'));

        // 3. Download/Tampilkan file PDF dengan nama rapi
        return $pdf->stream('Profil_Kedisiplinan_' . str_replace(' ', '_', $student->name) . '.pdf');
    }
    public function import(Request $request)
    {
        // Validasi file
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            Excel::import(new StudentsImport, $request->file('file'));
            return redirect()->route('students.index')->with('success', 'Data siswa berhasil diimport secara massal!');
        } catch (\Exception $e) {
            return redirect()->route('students.index')->with('error', 'Gagal mengimport data! Pastikan format file Excel sudah benar.');
        }
    }
}