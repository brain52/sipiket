<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\ActivityLog;
use App\Models\ClassRoom;
use App\Models\Lateness;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentPermit;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ClassRoomController extends Controller
{
    public function index()
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $classes = ClassRoom::with('waliKelas:id,name')
            ->withCount(['activeStudents'])
            ->orderByRaw("CASE level WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('name', 'asc')
            ->get();

        $availableTeachers = User::where('role', 'guru')
            ->whereDoesntHave('homeroomClass')
            ->orderBy('name', 'asc')
            ->get(['id', 'name']);

        return view('class_rooms.index', compact('classes', 'availableTeachers'));
    }

    public function store(Request $request)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:classes,name',
            'major' => 'required|string|max:50',
            'level' => 'required|in:X,XI,XII',
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', 'guru'),
                Rule::unique('classes', 'user_id'),
            ],
        ], [
            'name.required' => 'Nama kelas wajib diisi.',
            'name.unique' => 'Nama kelas tersebut sudah terdaftar.',
            'major.required' => 'Jurusan wajib diisi.',
            'level.in' => 'Tingkat kelas harus X, XI, atau XII.',
            'user_id.exists' => 'Wali kelas yang dipilih harus berstatus Guru.',
            'user_id.unique' => 'Guru tersebut sudah menjadi Wali Kelas di kelas lain!',
        ]);

        $kelas = ClassRoom::create([
            'name' => trim($validated['name']),
            'major' => trim($validated['major']),
            'level' => $validated['level'],
            'user_id' => $validated['user_id'] ?? null,
        ]);

        ActivityLog::record('Tambah Kelas', "Menambahkan kelas baru {$kelas->name} ({$kelas->major}).");

        return redirect()->route('class-rooms.index')->with('success', 'Kelas baru berhasil ditambahkan!');
    }

    public function edit($id)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $kelas = ClassRoom::findOrFail($id);

        // Hanya tampilkan guru yang belum memegang kelas lain (atau wali kelas saat ini)
        $waliKelas = User::where('role', 'guru')
            ->where(function ($q) use ($kelas) {
                $q->whereDoesntHave('homeroomClass')
                    ->orWhere('id', $kelas->user_id);
            })
            ->orderBy('name', 'asc')
            ->get();

        return view('class_rooms.edit', compact('kelas', 'waliKelas'));
    }

    public function update(Request $request, $id)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $kelas = ClassRoom::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('classes', 'name')->ignore($kelas->id)],
            'major' => 'required|string|max:50',
            'level' => 'required|in:X,XI,XII',
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', 'guru'),
                Rule::unique('classes', 'user_id')->ignore($kelas->id),
            ],
        ], [
            'name.required' => 'Nama kelas wajib diisi.',
            'name.unique' => 'Nama kelas tersebut sudah digunakan oleh kelas lain.',
            'major.required' => 'Jurusan wajib diisi.',
            'level.in' => 'Tingkat kelas harus X, XI, atau XII.',
            'user_id.exists' => 'Wali kelas yang dipilih harus berstatus Guru.',
            'user_id.unique' => 'Guru tersebut sudah menjadi Wali Kelas di kelas lain! Satu akun Wali Kelas hanya boleh mengampu satu kelas.',
        ]);

        $kelas->update([
            'name' => trim($validated['name']),
            'major' => trim($validated['major']),
            'level' => $validated['level'],
            'user_id' => $validated['user_id'] ?? null,
        ]);

        ActivityLog::record('Edit Kelas', "Memperbarui data kelas & wali kelas untuk {$kelas->name}.");

        return redirect()->route('class-rooms.index')->with('success', 'Data Kelas & Wali Kelas berhasil diperbarui!');
    }

    public function destroy($id)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $kelas = ClassRoom::findOrFail($id);

        if ($kelas->students()->exists()) {
            return redirect()->route('class-rooms.index')
                ->with('error', "Kelas {$kelas->name} tidak dapat dihapus karena masih memiliki data siswa/alumni.");
        }

        $namaKelas = $kelas->name;
        $kelas->delete();

        ActivityLog::record('Hapus Kelas', "Menghapus kelas {$namaKelas}.");

        return redirect()->route('class-rooms.index')->with('success', "Kelas {$namaKelas} berhasil dihapus!");
    }

    public function resetTahunAjaran()
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        // 1. Validasi pemetaan kelas tujuan sebelum memulai transaksi
        $allClasses = ClassRoom::withCount('activeStudents')->get();
        $classesByName = $allClasses->keyBy(fn ($c) => strtoupper(trim($c->name)));

        $promotionMapXiToXii = [];
        $promotionMapXToXi = [];
        $missingTargets = [];

        foreach ($allClasses as $class) {
            if ($class->active_students_count === 0) {
                continue;
            }

            if ($class->level === 'XI' && str_starts_with(strtoupper($class->name), 'XI')) {
                $targetName = 'XII' . substr($class->name, 2);
                $target = $classesByName->get(strtoupper(trim($targetName)));
                if (!$target) {
                    $missingTargets[] = "{$class->name} -> {$targetName}";
                } else {
                    $promotionMapXiToXii[$class->id] = $target->id;
                }
            } elseif ($class->level === 'X' && str_starts_with(strtoupper($class->name), 'X')) {
                $targetName = 'XI' . substr($class->name, 1);
                $target = $classesByName->get(strtoupper(trim($targetName)));
                if (!$target) {
                    $missingTargets[] = "{$class->name} -> {$targetName}";
                } else {
                    $promotionMapXToXi[$class->id] = $target->id;
                }
            }
        }

        if (!empty($missingTargets)) {
            return redirect()->back()->with(
                'error',
                'Gagal memproses kenaikan kelas karena kelas tujuan berikut belum dibuat: ' . implode(', ', $missingTargets) . '. Silakan tambahkan kelas tujuan terlebih dahulu.'
            );
        }

        try {
            DB::beginTransaction();

            $outgoingYear = Setting::currentAcademicYear();
            $nextYear = Setting::nextAcademicYear($outgoingYear);

            // A. Tandai academic_year tahun berjalan lalu arsipkan seluruh data kedisiplinan
            Absence::where('is_archived', false)->whereNull('academic_year')->update(['academic_year' => $outgoingYear]);
            Lateness::where('is_archived', false)->whereNull('academic_year')->update(['academic_year' => $outgoingYear]);
            Violation::where('is_archived', false)->whereNull('academic_year')->update(['academic_year' => $outgoingYear]);
            StudentPermit::where('is_archived', false)->whereNull('academic_year')->update(['academic_year' => $outgoingYear]);

            Absence::where('is_archived', false)->update(['is_archived' => true]);
            Lateness::where('is_archived', false)->update(['is_archived' => true]);
            Violation::where('is_archived', false)->update(['is_archived' => true]);
            StudentPermit::where('is_archived', false)->update(['is_archived' => true]);

            // B. Luluskan siswa aktif Kelas XII menjadi Alumni (is_alumni = true, tetap menyimpan kelas terakhirnya)
            $xiiClassIds = $allClasses->where('level', 'XII')->pluck('id')->all();
            if (!empty($xiiClassIds)) {
                Student::active()->whereIn('class_id', $xiiClassIds)->update(['is_alumni' => true]);
            }

            // C. Naikkan Kelas XI -> XII terlebih dahulu (agar tidak bertumpuk dengan X -> XI)
            foreach ($promotionMapXiToXii as $fromClassId => $toClassId) {
                Student::active()->where('class_id', $fromClassId)->update(['class_id' => $toClassId]);
            }

            // D. Naikkan Kelas X -> XI
            foreach ($promotionMapXToXi as $fromClassId => $toClassId) {
                Student::active()->where('class_id', $fromClassId)->update(['class_id' => $toClassId]);
            }

            // E. Reset seluruh penugasan Wali Kelas & majukan Tahun Ajaran Aktif ke periode berikutnya
            ClassRoom::query()->update(['user_id' => null]);

            $setting = Setting::first();
            if ($setting) {
                $setting->update(['current_academic_year' => $nextYear]);
            } else {
                Setting::create([
                    'app_name' => 'SI PIKET SMK',
                    'current_academic_year' => $nextYear,
                    'school_lat' => '-6.2088',
                    'school_lng' => '106.8456',
                    'max_radius' => 100,
                ]);
            }

            // F. Catat ke Log Aktivitas
            ActivityLog::record(
                'Reset Tahun Ajaran',
                "Admin beralih dari Tahun Ajaran {$outgoingYear} ke {$nextYear}: siswa kelas XII menjadi Alumni, kenaikan kelas X/XI otomatis, reset wali kelas, dan arsip data {$outgoingYear}."
            );

            DB::commit();

            return redirect()->back()->with(
                'success',
                "Tahun Ajaran Baru ({$nextYear}) berhasil dimulai! Catatan periode {$outgoingYear} tetap tersimpan di Arsip Laporan."
            );
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal reset tahun ajaran: ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->back()->with('error', 'Terjadi kesalahan sistem saat memproses Tahun Ajaran Baru. Silakan periksa log server.');
        }
    }
}
