<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\ClassRoom;
use App\Models\Absence;
use Illuminate\Http\Request;

class AbsenceController extends Controller
{
    // 1. HALAMAN REKAP ABSEN
    public function index()
    {
        // Izinkan semua role ini untuk masuk
        $allowedRoles = ['admin', 'piket', 'guru', 'walikelas', 'gurukelas'];
        abort_if(!in_array(auth()->user()->role, $allowedRoles), 403, 'Akses Ditolak!');

        // Tampilkan SEMUA data absen tanpa difilter berdasarkan kelas/wali kelas
        $absences = Absence::with(['student.classRoom', 'handler'])
                           ->latest('date')
                           ->paginate(15);

        return view('absences.index', compact('absences'));
    }

    // 2. HALAMAN FORMULIR ABSENSI MASAL
    public function create(Request $request)
    {
        $allowedRoles = ['admin', 'piket', 'guru', 'walikelas', 'gurukelas'];
        abort_if(!in_array(auth()->user()->role, $allowedRoles), 403, 'Akses Ditolak!');

        $selectedClass = $request->get('class_id');
        $classRooms = ClassRoom::all();
        $students = [];

        // Ambil data siswa berdasarkan kelas yang dipilih dari Dropdown
        if ($selectedClass) {
            $students = Student::where('class_id', $selectedClass)->orderBy('name', 'asc')->get();
        }

        return view('absences.create', compact('classRooms', 'students', 'selectedClass'));
    }

    // 3. PROSES SIMPAN ABSENSI
    public function store(Request $request)
    {
        $allowedRoles = ['admin', 'piket', 'guru', 'walikelas', 'gurukelas'];
        abort_if(!in_array(auth()->user()->role, $allowedRoles), 403, 'Akses Ditolak!');

        $request->validate([
            'class_id' => 'required',
            'date' => 'required|date',
            'attendance' => 'required|array', 
            'notes' => 'nullable|array', 
        ]);

        $date = $request->date;

        foreach ($request->attendance as $studentId => $status) {
            if ($status == 'hadir') {
                // Hapus jika diubah menjadi hadir
                Absence::where('student_id', $studentId)->where('date', $date)->delete();
            } else {
                $note = $request->notes[$studentId] ?? null; 

                Absence::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'date' => $date
                    ],
                    [
                        'status' => $status, 
                        'notes' => $note, 
                        'user_id' => auth()->user()->id 
                    ]
                );
            }
        }

        $className = ClassRoom::find($request->class_id)->name ?? 'Kelas';
        \App\Models\ActivityLog::record('Absensi Siswa', "Mengisi absensi kelas {$className} untuk tanggal {$date}.");

        return redirect()->route('absences.create', ['class_id' => $request->class_id])
                         ->with('success', 'Absensi berhasil disimpan (Hanya merekam siswa yang tidak hadir)!');
    }

    // 4. HAPUS DATA ABSENSI
    public function destroy($id)
    {
        // Hanya Admin dan Piket yang boleh MENGHAPUS data (Guru hanya bisa input & lihat)
        abort_if(!in_array(auth()->user()->role, ['admin', 'piket']), 403, 'Hanya Admin/Piket yang boleh menghapus data!');

        $absence = Absence::findOrFail($id);
        $absence->delete();

        return redirect()->back()->with('success', 'Data riwayat ketidakhadiran berhasil dihapus!');
    }
}