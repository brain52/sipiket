<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ViolationCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ViolationCategoryController extends Controller
{
    public function index()
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $categories = ViolationCategory::withCount('violations')
            ->orderByDesc('is_active')
            ->orderByRaw("CASE level WHEN 'Ringan' THEN 1 WHEN 'Sedang' THEN 2 WHEN 'Berat' THEN 3 ELSE 4 END")
            ->orderBy('points', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return view('violation_categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:violation_categories,name',
            'level' => 'required|in:Ringan,Sedang,Berat',
            'points' => 'required|integer|min:0|max:500',
            'default_action' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama jenis pelanggaran wajib diisi.',
            'name.unique' => 'Jenis pelanggaran tersebut sudah terdaftar di master.',
            'level.in' => 'Tingkat pelanggaran harus Ringan, Sedang, atau Berat.',
            'points.integer' => 'Bobot poin harus berupa angka bulat (0 - 500).',
        ]);

        $cat = ViolationCategory::create([
            'name' => trim($validated['name']),
            'level' => $validated['level'],
            'points' => (int) $validated['points'],
            'default_action' => !empty($validated['default_action']) ? trim($validated['default_action']) : null,
            'is_active' => true,
        ]);

        ActivityLog::record('Tambah Master Tata Tertib', "Menambahkan jenis pelanggaran '{$cat->name}' ({$cat->level}, {$cat->points} Poin).");

        return redirect()->route('violation-categories.index')->with('success', 'Master jenis pelanggaran berhasil ditambahkan!');
    }

    public function update(Request $request, ViolationCategory $violation_category)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('violation_categories', 'name')->ignore($violation_category->id)],
            'level' => 'required|in:Ringan,Sedang,Berat',
            'points' => 'required|integer|min:0|max:500',
            'default_action' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Nama jenis pelanggaran wajib diisi.',
            'name.unique' => 'Jenis pelanggaran tersebut sudah terdaftar di master.',
            'level.in' => 'Tingkat pelanggaran harus Ringan, Sedang, atau Berat.',
        ]);

        $violation_category->update([
            'name' => trim($validated['name']),
            'level' => $validated['level'],
            'points' => (int) $validated['points'],
            'default_action' => !empty($validated['default_action']) ? trim($validated['default_action']) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record('Edit Master Tata Tertib', "Memperbarui jenis pelanggaran '{$violation_category->name}' ({$violation_category->points} Poin).");

        return redirect()->route('violation-categories.index')->with('success', 'Data master tata tertib berhasil diperbarui!');
    }

    public function destroy(ViolationCategory $violation_category)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $name = $violation_category->name;
        $violation_category->delete();

        ActivityLog::record('Hapus Master Tata Tertib', "Menghapus jenis pelanggaran '{$name}' dari master tata tertib.");

        return redirect()->route('violation-categories.index')->with('success', 'Jenis pelanggaran berhasil dihapus dari master!');
    }
}
