@extends('layouts.app')

@section('content')

<!-- === CSS KHUSUS ENTERPRISE UI === -->
<style>
    .modern-card {
        border-radius: 15px;
        border: none;
        box-shadow: 0 4px 6px rgba(0,0,0,0.04);
        transition: all 0.3s ease;
    }
    .modern-card .card-header {
        background-color: #ffffff;
        border-bottom: 2px solid #f1f5f9;
        padding: 1.25rem 1.5rem 1rem 1.5rem;
        border-radius: 15px 15px 0 0;
    }
    .form-control:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.1);
    }
    .profile-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background-color: #e9ecef;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: #6c757d;
        margin: 0 auto;
    }
</style>

<div class="container-fluid pt-3 mb-5">
    
    <!-- HEADER -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-person-badge-fill text-primary me-2"></i> Profil Pengguna</h4>
        <p class="text-muted mb-0 small">Lihat informasi akun dan kelola keamanan kata sandi Anda.</p>
    </div>

    <!-- NOTIFIKASI SUKSES & ERROR -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert" style="border-radius: 10px;">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row gy-4 align-items-stretch">
        
        <!-- BAGIAN KIRI: INFO PROFIL -->
        <div class="col-lg-4">
            <div class="card modern-card shadow-sm h-100">
                <div class="card-body p-4 text-center">
                    <div class="profile-avatar mb-3 shadow-sm border border-light border-4">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-0">{{ auth()->user()->name }}</h5>
                    <p class="text-muted small mb-3">{{ auth()->user()->email }}</p>
                    
                    <div>
                        @if(auth()->user()->role == 'admin')
                            <span class="badge bg-danger px-4 py-2 rounded-pill shadow-sm"><i class="bi bi-shield-lock-fill me-1"></i> Administrator IT</span>
                        @elseif(auth()->user()->role == 'piket')
                            <span class="badge bg-primary px-4 py-2 rounded-pill shadow-sm"><i class="bi bi-person-badge-fill me-1"></i> Guru Piket</span>
                        @else
                            <span class="badge bg-success px-4 py-2 rounded-pill shadow-sm"><i class="bi bi-book-fill me-1"></i> Guru</span>
                        @endif
                    </div>

                    <hr class="my-4 text-muted">
                    
                    <div class="text-start">
                        <p class="text-muted small fw-bold mb-1">Status Akun</p>
                        <p class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Aktif</p>
                        
                        <p class="text-muted small fw-bold mb-1 mt-3">Bergabung Sejak</p>
                        <p class="text-dark fw-medium"><i class="bi bi-calendar-check me-1 text-muted"></i> {{ auth()->user()->created_at->format('d F Y') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- BAGIAN KANAN: FORM GANTI PASSWORD -->
        <div class="col-lg-8">
            <div class="card modern-card shadow-sm h-100">
                <div class="card-header">
                    <h6 class="mb-0 fw-bold text-secondary"><i class="bi bi-key-fill text-warning me-2"></i> Ubah Kata Sandi (Password)</h6>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('profile.password.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-secondary">Password Saat Ini</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-unlock"></i></span>
                                <input type="password" name="current_password" class="form-control bg-light border-start-0 @error('current_password') is-invalid @enderror" placeholder="Masukkan password lama Anda" required>
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-secondary">Password Baru</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-primary border-end-0"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" name="password" class="form-control border-start-0 @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-secondary">Konfirmasi Password Baru</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-primary border-end-0"><i class="bi bi-check-circle-fill"></i></span>
                                <input type="password" name="password_confirmation" class="form-control border-start-0" placeholder="Ketik ulang password baru" required>
                            </div>
                        </div>

                        <div class="alert alert-info border-0 shadow-sm d-flex align-items-start small" style="border-radius: 10px;">
                            <i class="bi bi-info-circle-fill fs-5 me-2 mt-1"></i>
                            <div>
                                Pastikan password baru Anda mudah diingat tetapi sulit ditebak orang lain. Jangan gunakan nama atau tanggal lahir sebagai password.
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top text-end">
                            <button type="submit" class="btn btn-primary fw-bold px-4 shadow-sm" style="border-radius: 8px;">
                                <i class="bi bi-floppy-fill me-2"></i> Simpan Password Baru
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection