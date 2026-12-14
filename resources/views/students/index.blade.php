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
    .student-link {
        color: #0d6efd;
        text-decoration: none;
        transition: all 0.2s ease-in-out;
    }
    .student-link:hover {
        color: #0043a6;
        text-decoration: underline;
    }
    .btn-action {
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
    }
    
    /* Mempercantik Kolom Pencarian */
    .search-input-group .input-group-text {
        background-color: #f8f9fa;
        border-right: none;
        color: #6c757d;
    }
    .search-input-group .form-control {
        background-color: #f8f9fa;
        border-left: none;
    }
    .search-input-group .form-control:focus {
        background-color: #ffffff;
        box-shadow: none;
        border-color: #dee2e6;
    }
</style>

<div class="container-fluid pt-3 mb-5">
    
    <!-- HEADER & TOMBOL TAMBAH (DIPERBAIKI DENGAN FLEXBOX KOKOH) -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <!-- Bagian Teks (Kiri) -->
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-people-fill text-primary me-2"></i> Data Siswa</h4>
            <p class="text-muted mb-0 small">Kelola informasi profil, kelas, dan data induk siswa.</p>
        </div>
        
        <!-- Bagian Tombol (Kanan) -->
        @if(auth()->user()->role == 'admin')
        <div class="d-flex flex-wrap gap-2">
            <!-- Tombol Import Excel -->
            <button type="button" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#importModal" style="border-radius: 10px;">
                <i class="bi bi-file-earmark-excel-fill fs-5"></i> <span class="d-none d-sm-inline">Import Excel</span>
            </button>
            
            <a href="{{ route('students.create') }}" class="btn btn-primary fw-bold shadow-sm d-flex align-items-center gap-2 px-3 py-2" style="border-radius: 10px;">
                <i class="bi bi-plus-lg fs-5"></i> <span class="d-none d-sm-inline">Tambah Siswa</span>
            </a>
        </div>
        @endif
    </div>

    <!-- KOLOM PENCARIAN MODERN -->
    <div class="card modern-card shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('students.index') }}" method="GET" class="m-0">
                <div class="input-group search-input-group">
                    <span class="input-group-text rounded-start-3"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau NIS siswa..." value="{{ request('search') }}">
                    <button type="submit" class="btn btn-primary fw-bold px-4">Cari</button>
                    @if(request('search'))
                        <a href="{{ route('students.index') }}" class="btn btn-outline-danger fw-bold px-3 rounded-end-3" title="Reset Pencarian">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- KARTU TABEL DATA SISWA -->
    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Daftar Seluruh Siswa</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">NIS</th>
                            <th class="text-secondary">Nama Lengkap</th>
                            <th class="text-secondary">Kelas</th>
                            <th class="text-secondary">Gender</th>
                            <th class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $s)
                        <tr class="border-bottom border-light">
                            <td class="ps-4 fw-bold text-secondary">{{ $s->nis }}</td>
                            <td>
                                <a href="{{ route('students.show', $s->id) }}" class="student-link fw-bold" title="Lihat Profil {{ $s->name }}">
                                    {{ $s->name }}
                                </a>
                            </td>
                            <td>
                                <span class="badge bg-info text-dark rounded-pill px-3 shadow-sm">
                                    {{ $s->classRoom?->name ?? 'Belum ada kelas' }}
                                </span>
                            </td>
                            <td>
                                @if($s->gender == 'L')
                                    <span class="text-primary fw-medium"><i class="bi bi-gender-male me-1"></i> Laki-laki</span>
                                @else
                                    <span class="text-danger fw-medium"><i class="bi bi-gender-female me-1"></i> Perempuan</span>
                                @endif
                            </td>
                            <td class="text-center py-2">
                                @if(auth()->user()->role == 'admin')
                                    <div class="d-flex justify-content-center gap-2">
                                        <a href="{{ route('students.edit', $s->id) }}" class="btn btn-sm btn-warning text-dark btn-action shadow-sm px-2 px-md-3" title="Edit Siswa">
                                            <i class="bi bi-pencil-square"></i><span class="d-none d-md-inline ms-1 fw-bold">Edit</span>
                                        </a>
                                        
                                        <form id="delete-form-{{ $s->id }}" action="{{ route('students.destroy', $s->id) }}" method="POST" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-sm btn-danger btn-action shadow-sm px-2 px-md-3" onclick="konfirmasiHapus({{ $s->id }})" title="Hapus Siswa">
                                                <i class="bi bi-trash-fill"></i><span class="d-none d-md-inline ms-1 fw-bold">Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="badge bg-secondary opacity-75 px-3 py-2 rounded-pill"><i class="bi bi-eye-fill me-1"></i> Hanya Lihat</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-search fs-1 d-block mb-3 opacity-50"></i>
                                Tidak ada data siswa yang ditemukan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <!-- PAGINATION -->
            @if($students->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $students->appends(request()->query())->links() }}
            </div>
            @endif
            
        </div>
    </div>
</div>

<!-- === SCRIPT === -->
<script>
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Apakah Anda Yakin?',
            text: "Data siswa ini beserta seluruh catatan pelanggaran & keterlambatannya akan terhapus permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus Data!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + id).submit();
            }
        })
    }
</script>

<!-- Modal Import Excel -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none;">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fw-bold text-dark" id="importModalLabel">
                    <i class="bi bi-file-earmark-excel-fill text-success me-2"></i> Import Data Siswa
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="{{ route('students.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-muted small mb-4">Unggah file Excel (<code>.xlsx</code>) untuk memasukkan ratusan data siswa sekaligus ke dalam database.</p>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary small">Pilih File Excel</label>
                        <input type="file" name="file" class="form-control form-control-lg bg-light" accept=".xlsx, .xls, .csv" required>
                    </div>

                    <div class="alert alert-info border-0 shadow-sm d-flex align-items-start" style="border-radius: 10px;">
                        <i class="bi bi-info-circle-fill fs-5 me-2 mt-1"></i>
                        <div class="small">
                            <strong>Format Wajib Baris Pertama (Header):</strong><br>
                            Kolom A: <code>nis</code><br>
                            Kolom B: <code>nama</code><br>
                            Kolom C: <code>id_kelas</code> (Angka ID dari master kelas)<br>
                            Kolom D: <code>gender</code> (Isi dengan L atau P)
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer border-top-0 pb-4 px-4">
                    <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal" style="border-radius: 8px;">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold px-4" style="border-radius: 8px;">
                        <i class="bi bi-cloud-arrow-up-fill me-2"></i> Mulai Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection