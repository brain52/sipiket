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
    .modern-card:hover {
        box-shadow: 0 8px 15px rgba(0,0,0,0.08);
    }
    .modern-card .card-header {
        background-color: #ffffff;
        border-bottom: 2px solid #f1f5f9;
        padding: 1.25rem 1.5rem 1rem 1.5rem;
        border-radius: 15px 15px 0 0;
    }
    .btn-action {
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
    }
</style>

<div class="container-fluid pt-3 mb-5">
    
    <!-- HEADER & TOMBOL TAMBAH (RESPONSIF) -->
    <div class="row align-items-center mb-4 gy-3">
        <!-- Bagian Teks (Kiri) -->
        <div class="col-md-7 col-lg-8">
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-people-fill text-primary me-2"></i> Manajemen Pengguna</h4>
            <p class="text-muted mb-0 small">Kelola data akun, hak akses (role), dan kredensial login sistem.</p>
        </div>
        
        <!-- Bagian Tombol (Kanan) -->
        <div class="col-md-5 col-lg-4 d-flex justify-content-md-end">
            <a href="{{ route('users.create') }}" class="btn btn-primary fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 px-4 py-2 flex-grow-1 flex-md-grow-0" style="border-radius: 10px;">
                <i class="bi bi-person-plus-fill fs-5"></i> Tambah Akun Baru
            </a>
        </div>
    </div>

    <!-- KARTU TABEL DATA -->
    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Daftar Pengguna Sistem</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th width="5%" class="text-center text-secondary">No</th>
                            <th class="text-secondary">Nama Pengguna</th>
                            <th class="text-secondary">Email / Username</th>
                            <th class="text-center text-secondary">Hak Akses (Role)</th>
                            <th width="15%" class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $index => $user)
                        <tr class="border-bottom border-light">
                            <td class="text-center fw-medium text-secondary">{{ $index + 1 }}</td>
                            <td>
                                <span class="fw-bold text-dark">{{ $user->name }}</span>
                            </td>
                            <td class="text-muted">
                                <i class="bi bi-envelope me-1 opacity-75"></i> {{ $user->email }}
                            </td>

                            <td class="text-center">
                                @if($user->role == 'admin')
                                    <span class="badge bg-danger px-3 py-2 rounded-pill shadow-sm">
                                        <i class="bi bi-shield-lock-fill me-1"></i> Admin
                                    </span>
                                @elseif($user->role == 'piket')
                                    <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm">
                                        <i class="bi bi-person-badge-fill me-1"></i> Guru Piket
                                    </span>
                                @elseif($user->role == 'guru')
                                    <span class="badge bg-success px-3 py-2 rounded-pill shadow-sm">
                                        <i class="bi bi-book-fill me-1"></i> Guru
                                    </span>
                                @else
                                    <span class="badge bg-secondary px-3 py-2 rounded-pill shadow-sm opacity-75">
                                        <i class="bi bi-question-circle-fill me-1"></i> Belum Diatur
                                    </span>
                                @endif
                            </td>
                            
                            <td class="text-center py-2">
                                <div class="d-flex justify-content-center gap-2">
                                    <!-- Tombol Edit -->
                                    <a href="{{ route('users.edit', $user->id) }}" class="btn btn-sm btn-warning text-dark btn-action shadow-sm px-2 px-md-3" title="Edit Akun">
                                        <i class="bi bi-pencil-square"></i><span class="d-none d-md-inline ms-1 fw-bold">Edit</span>
                                    </a>

                                    <!-- Tombol Hapus (Disembunyikan jika user yang login) -->
                                    @if(auth()->id() != $user->id)
                                    <form id="delete-form-{{ $user->id }}" action="{{ route('users.destroy', $user->id) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-sm btn-danger btn-action shadow-sm px-2 px-md-3" onclick="konfirmasiHapus({{ $user->id }})" title="Hapus Akun">
                                            <i class="bi bi-trash-fill"></i><span class="d-none d-md-inline ms-1 fw-bold">Hapus</span>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-1 d-block mb-3 opacity-50"></i>
                                Belum ada data pengguna.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Script SweetAlert Konfirmasi Hapus -->
<script>
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Hapus Akun Ini?',
            text: "Pengguna ini tidak akan bisa lagi mengakses sistem SI PIKET!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus Akun!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + id).submit();
            }
        })
    }
</script>
@endsection