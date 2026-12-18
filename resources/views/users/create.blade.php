@extends('layouts.app')

@section('content')
<div class="container-fluid pt-3">
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3" style="border-top-left-radius: 15px; border-top-right-radius: 15px;">
            <h5 class="mb-0 fw-bold text-secondary"><i class="bi bi-person-plus-fill text-primary me-2"></i> Tambah Akun Pengguna</h5>
            <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">Kembali</a>
        </div>

        <div class="card-body p-4 p-md-5">
            <form action="{{ route('users.store') }}" method="POST">
                @csrf

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold text-muted small">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-lg bg-light fs-6" placeholder="Masukkan nama lengkap" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold text-muted small">Email (Untuk Login)</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg bg-light fs-6" placeholder="contoh@sekolah.sch.id" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label fw-bold text-muted small">Password (Min. 8 Karakter)</label>
                        <div class="input-group input-group-lg">
                            <input type="password" name="password" id="password" class="form-control bg-light fs-6" minlength="8" placeholder="Masukkan password" required>
                            <button class="btn btn-outline-secondary d-flex align-items-center justify-content-center bg-white" type="button" id="togglePassword" style="width: 50px;">
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label fw-bold text-muted small">Hak Akses (Role)</label>
                        <select name="role" class="form-select form-select-lg bg-light fs-6" required>
                            <option value="" disabled {{ old('role') ? '' : 'selected' }}>-- Pilih Role --</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="piket" {{ old('role') === 'piket' ? 'selected' : '' }}>Guru Piket</option>
                            <option value="guru" {{ old('role') === 'guru' ? 'selected' : '' }}>Guru (Bisa Akses Absen & Laporan Kelasku)</option>
                        </select>
                    </div>
                </div>

                <div class="text-end border-top pt-4">
                    <button type="submit" class="btn btn-primary btn-lg px-5 fw-bold shadow-sm" style="border-radius: 10px;">
                        <i class="bi bi-floppy-fill me-1"></i> Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const togglePassword = document.getElementById("togglePassword");
        const passwordInput = document.getElementById("password");
        const eyeIcon = document.getElementById("eyeIcon");

        togglePassword.addEventListener("click", function () {
            const isPassword = passwordInput.getAttribute("type") === "password";
            passwordInput.setAttribute("type", isPassword ? "text" : "password");
            eyeIcon.className = isPassword ? "bi bi-eye-slash" : "bi bi-eye";
        });
    });
</script>
@endsection
