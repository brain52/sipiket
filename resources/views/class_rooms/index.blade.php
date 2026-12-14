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
        transition: all 0.3s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 10px rgba(0,0,0,0.1) !important;
    }
</style>

<div class="container-fluid pt-3 mb-5">
    
    <!-- Header & Tombol Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-buildings-fill text-primary me-2"></i> Manajemen Kelas</h4>
            <p class="text-muted mb-0 small">Atur data kelas dan wali kelas untuk tahun ajaran berjalan.</p>
        </div>

        <form action="{{ route('reset.tahun.ajaran') }}" method="POST" id="form-reset">
            @csrf
            <!-- Tombol dibebaskan dari w-100 agar ukurannya proporsional, namun tetap rapi di HP -->
            <button type="button" onclick="konfirmasiReset()" class="btn btn-danger btn-action fw-bold shadow-sm d-flex align-items-center gap-2 px-4 py-2" style="border-radius: 10px;">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i> Mulai Tahun Ajaran Baru
            </button>
        </form>
    </div>

    <!-- Table Card -->
    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Daftar Kelas & Wali Kelas</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tingkat</th>
                            <th class="text-secondary">Nama Kelas</th>
                            <th class="text-secondary">Jurusan</th>
                            <th class="text-secondary">Wali Kelas</th>
                            <th class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($classes as $kelas)
                        <tr class="border-bottom border-light">
                            <td class="ps-4 fw-bold fs-5 text-dark">{{ $kelas->level }}</td>
                            <td class="fw-bold text-primary">{{ $kelas->name }}</td>
                            <td class="text-muted fw-medium">{{ $kelas->major }}</td>
                            <td>
                                @php
                                    $wali = $users->where('id', $kelas->user_id)->first();
                                @endphp
                                
                                @if($wali)
                                    <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm">
                                        <i class="bi bi-person-check-fill me-1"></i> {{ $wali->name }}
                                    </span>
                                @else
                                    <span class="badge bg-secondary px-3 py-2 rounded-pill opacity-75">
                                        <i class="bi bi-person-x-fill me-1"></i> Belum Diatur
                                    </span>
                                @endif
                            </td>
                            <td class="text-center py-3">
                                <a href="{{ route('class-rooms.edit', $kelas->id) }}" class="btn btn-sm btn-warning text-dark fw-bold btn-action shadow-sm px-3" style="border-radius: 8px;">
                                    <i class="bi bi-person-gear me-1"></i> Pilih Wali Kelas
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                Belum ada data kelas yang terdaftar.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Script SweetAlert Konfirmasi Reset -->
<script>
    function konfirmasiReset() {
        Swal.fire({
            title: 'PERINGATAN!',
            html: "Apakah Anda yakin ingin memulai Tahun Ajaran Baru?<br><br>" +
                  "<div class='text-start px-3'>" +
                  "<b>1.</b> Mengarsipkan seluruh data Absensi, Keterlambatan, dan Pelanggaran.<br>" +
                  "<b>2.</b> Mereset poin siswa menjadi 0.<br>" +
                  "<b>3.</b> Menaikkan tingkat kelas siswa secara otomatis.<br>" +
                  "<b>4.</b> Mengosongkan data penugasan Wali Kelas saat ini.</div><br>" +
                  "<span class='text-danger fw-bold'>Pastikan Anda sudah mencetak laporan rekap sebelum melakukan ini!</span>",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545', 
            cancelButtonColor: '#6c757d',  
            confirmButtonText: 'Ya, Mulai & Arsipkan!',
            cancelButtonText: 'Batal',
            reverseButtons: true 
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('form-reset').submit();
            }
        });
    }
</script>
@endsection