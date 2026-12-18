<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('homeroomClass:id,name,user_id')->latest()->get();
        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,piket,guru',
        ]);

        $user = User::create([
            'name' => trim($request->name),
            'email' => strtolower(trim($request->email)),
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        ActivityLog::record('Tambah Pengguna', "Menambahkan akun pengguna baru {$user->name} ({$user->role}).");

        return redirect()->route('users.index')->with('success', 'Akun berhasil ditambahkan!');
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:admin,piket,guru',
        ]);

        // Jika sebelumnya guru wali kelas lalu diubah bukan guru, lepaskan jabatan wali kelasnya
        if ($user->role === 'guru' && $request->role !== 'guru') {
            ClassRoom::where('user_id', $user->id)->update(['user_id' => null]);
        }

        $user->update([
            'name' => trim($request->name),
            'email' => strtolower(trim($request->email)),
            'role' => $request->role,
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        ActivityLog::record('Edit Pengguna', "Memperbarui akun pengguna {$user->name} ({$user->role}).");

        return redirect()->route('users.index')->with('success', 'Akun pengguna berhasil diperbarui!');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri!');
        }

        $name = $user->name;
        $role = $user->role;
        $user->delete();

        ActivityLog::record('Hapus Pengguna', "Menghapus akun pengguna {$name} ({$role}). Riwayat pencatatan siswa tetap dipertahankan.");

        return redirect()->route('users.index')->with('success', 'Akun pengguna berhasil dihapus (data riwayat siswa tetap aman)!');
    }
}
