@extends('layouts.app')

@section('content')
<div class="container-fluid pt-3">
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3" style="border-top-left-radius: 15px; border-top-right-radius: 15px;">
            <h5 class="mb-0 fw-bold text-secondary">👥 Tambah Akun Pengguna</h5>
            <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">Kembali</a>
        </div>
        
        <div class="card-body p-4 p-md-5">
            
            <!-- === TAMBAHAN: KOTAK PENAMPIL ERROR DARI LARAVEL === -->
            @if ($errors->any())
                <div class="alert alert-danger shadow-sm mb-4" style="border-radius: 10px;">
                    <div class="fw-bold mb-1">⚠️ Gagal Menyimpan:</div>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <!-- ==================================================== -->

            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold text-muted small">Nama Lengkap</label>
                        <!-- Tambahan value="{{ old('name') }}" agar nama tidak hilang jika error -->
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-lg bg-light fs-6" placeholder="Masukkan nama lengkap" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold text-muted small">Email (Untuk Login)</label>
                        <!-- Tambahan value="{{ old('email') }}" agar email tidak hilang jika error -->
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg bg-light fs-6" placeholder="contoh@sekolah.com" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label fw-bold text-muted small">Password</label>
                        <div class="input-group input-group-lg">
                            <input type="password" name="password" id="password" class="form-control bg-light fs-6" placeholder="Masukkan password" required>
                            
                            <button class="btn btn-outline-secondary d-flex align-items-center justify-content-center bg-white" type="button" id="togglePassword" style="width: 50px;">
                                <!-- Ikon Mata Terbuka -->
                                <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                    <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                                </svg>
                                <!-- Ikon Mata Tertutup (Disembunyikan di awal) -->
                                <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="d-none" viewBox="0 0 16 16">
                                    <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.028 7.028 0 0 0-2.79.588l.77.771A5.944 5.944 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.134 13.134 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755-.165.165-.337.328-.517.486l.708.709z"/>
                                    <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829l.822.822zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829z"/>
                                    <path d="M3.35 5.47c-.18.16-.353.322-.518.487A13.134 13.134 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7.029 7.029 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12-.708.708z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                   <div class="col-md-6 mb-4">
                        <label class="form-label fw-bold text-muted small">Hak Akses (Role)</label>
                        <select name="role" class="form-select form-select-lg bg-light fs-6" required>
                            <option value="" disabled selected>-- Pilih Role --</option>
                            <!-- Tambahan logika old() agar pilihan tersimpan jika terjadi error -->
                            <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="piket" {{ old('role') == 'piket' ? 'selected' : '' }}>Guru Piket</option>
                            <option value="guru" {{ old('role') == 'guru' ? 'selected' : '' }}>Guru (Bisa Akses Absen & Laporan Kelasku)</option>
                        </select>
                    </div>
                </div>

                <div class="text-end border-top pt-4">
                    <button type="submit" class="btn btn-primary btn-lg px-5 fw-bold shadow-sm" style="border-radius: 10px;">
                        💾 Simpan Akun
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
        const eyeOpen = document.getElementById("eyeOpen");
        const eyeClosed = document.getElementById("eyeClosed");

        togglePassword.addEventListener("click", function () {
            const isPassword = passwordInput.getAttribute("type") === "password";
            
            passwordInput.setAttribute("type", isPassword ? "text" : "password");
            
            if (isPassword) {
                eyeOpen.classList.add("d-none");
                eyeClosed.classList.remove("d-none");
            } else {
                eyeClosed.classList.add("d-none");
                eyeOpen.classList.remove("d-none");
            }
        });
    });
</script>
@endsection