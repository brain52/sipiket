<?php

namespace App\Http\Controllers;

use App\Models\ClassRoom;
use App\Models\User;
use App\Models\Student; // Ditambahkan untuk proses kenaikan kelas
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; // Ditambahkan untuk pengamanan database (Transaction)

class ClassRoomController extends Controller
{
    // 1. Menampilkan daftar kelas
    public function index()
    {
        // Hanya Admin yang boleh masuk
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        $classes = ClassRoom::orderBy('level', 'asc')->orderBy('name', 'asc')->get();
        $users = User::all(); // Untuk mencocokkan ID dengan Nama Wali Kelas
        
        return view('class_rooms.index', compact('classes', 'users'));
    }

    // 2. Menampilkan form edit (Pilih Wali Kelas)
    public function edit($id)
    {
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        $kelas = ClassRoom::findOrFail($id);
        
        // SESUAIKAN: Tarik pengguna dengan role 'guru' (karena role walikelas sudah dihapus)
        $waliKelas = User::where('role', 'guru')->get();

        return view('class_rooms.edit', compact('kelas', 'waliKelas'));
    }

    // 3. Menyimpan perubahan Wali Kelas
    public function update(Request $request, $id)
    {
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        $request->validate([
            'name' => 'required',
            'major' => 'required',
            'level' => 'required',
            // user_id tidak di-require agar bisa dikosongkan jika wali kelas resign
        ]);

        $kelas = ClassRoom::findOrFail($id);
        $kelas->update([
            'name' => $request->name,
            'major' => $request->major,
            'level' => $request->level,
            'user_id' => $request->user_id,
        ]);

        return redirect()->route('class-rooms.index')->with('success', 'Data Kelas & Wali Kelas berhasil diperbarui!');
    }

    // 4. Fitur Reset Tahun Ajaran Baru (Arsip & Naik Kelas Otomatis)
    public function resetTahunAjaran()
    {
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        try {
            // Gunakan Transaction agar jika di tengah jalan gagal, database otomatis dikembalikan ke awal
            DB::beginTransaction();

            // --- A. ARSIPKAN DATA KEDISIPLINAN LAMA ---
            \App\Models\Absence::where('is_archived', 0)->update(['is_archived' => 1]);
            \App\Models\Lateness::where('is_archived', 0)->update(['is_archived' => 1]);
            \App\Models\Violation::where('is_archived', 0)->update(['is_archived' => 1]);

            // --- B. NAIK KELAS OTOMATIS ---
            $students = Student::all();
            
            foreach ($students as $student) {
                $currentClass = ClassRoom::find($student->class_id);
                
                if ($currentClass) {
                    $nextClassName = '';
                    
                    // Logika perubahan nama kelas (Contoh: XA menjadi XIA)
                    if ($currentClass->level == 'X') {
                        $nextClassName = 'XI' . substr($currentClass->name, 1);
                    } elseif ($currentClass->level == 'XI') {
                        $nextClassName = 'XII' . substr($currentClass->name, 2);
                    } elseif ($currentClass->level == 'XII') {
                        // Jika kelas XII, siswa dianggap Lulus (class_id dikosongkan)
                        Student::where('id', $student->id)->update(['class_id' => null]);
                        continue;
                    }

                    // Cari ID kelas tujuan di database berdasarkan nama kelas baru
                    $nextClass = ClassRoom::where('name', $nextClassName)->first();
                    
                    if ($nextClass) {
                        Student::where('id', $student->id)->update(['class_id' => $nextClass->id]);
                    }
                }
            }

            // --- C. RESET WALI KELAS ---
            // Kosongkan seluruh data penugasan Wali Kelas saat ini
            ClassRoom::query()->update(['user_id' => null]);

            // --- D. CATAT AKTIVITAS KE LOG ---
            \App\Models\ActivityLog::record('Reset Tahun Ajaran', 'Admin memulai tahun ajaran baru: Kenaikan kelas otomatis, reset wali kelas, dan arsip data kedisiplinan.');

            DB::commit(); // Simpan semua perubahan ke database secara permanen

            return redirect()->back()->with('success', 'Tahun Ajaran Baru berhasil dimulai! Siswa naik kelas otomatis dan catatan tahun lalu telah diarsipkan.');

        } catch (\Exception $e) {
            DB::rollBack(); // Batalkan semua perintah jika terjadi error
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memproses Tahun Ajaran Baru: ' . $e->getMessage());
        }
    }
}