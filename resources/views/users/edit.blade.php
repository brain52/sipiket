@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-radius: 15px 15px 0 0;">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i> Edit Akun Pengguna</h5>
                    <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">Kembali</a>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('users.update', $user->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Email (Untuk Login)</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Password Baru <small class="text-danger">(Kosongkan jika tidak ingin ganti password)</small></label>
                            <input type="password" name="password" class="form-control" minlength="8">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Hak Akses (Role)</label>
                            <select name="role" class="form-select" required>
                                <option value="" disabled>-- Pilih Role --</option>
                                <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="piket" {{ old('role', $user->role) === 'piket' ? 'selected' : '' }}>Guru Piket</option>
                                <option value="guru" {{ old('role', $user->role) === 'guru' ? 'selected' : '' }}>Guru (Bisa Akses Absen & Laporan Kelasku)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-warning w-100 fw-bold text-dark">Update Akun</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
