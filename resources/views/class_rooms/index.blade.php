@extends('layouts.app')

@section('content')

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
            <p class="text-muted mb-0 small">
                Tahun Ajaran Aktif: <span class="badge bg-primary">{{ \App\Models\Setting::currentAcademicYear() }}</span> &bull;
                Atur data kelas dan wali kelas (1 akun Wali Kelas khusus mengampu 1 kelas).
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-action fw-bold shadow-sm d-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addClassModal" style="border-radius: 10px;">
                <i class="bi bi-plus-lg fs-5"></i> Tambah Kelas Baru
            </button>

            <form action="{{ route('reset.tahun.ajaran') }}" method="POST" id="form-reset" class="m-0">
                @csrf
                <button type="button" onclick="konfirmasiReset()" class="btn btn-danger btn-action fw-bold shadow-sm d-flex align-items-center gap-2 px-3 py-2" style="border-radius: 10px;">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i> Mulai Tahun Ajaran Baru
                </button>
            </form>
        </div>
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
                            <th class="text-center text-secondary">Siswa Aktif</th>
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
                            <td class="text-center">
                                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">{{ $kelas->active_students_count }} Siswa</span>
                            </td>
                            <td>
                                @if($kelas->waliKelas)
                                    <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm">
                                        <i class="bi bi-person-check-fill me-1"></i> {{ $kelas->waliKelas->name }}
                                    </span>
                                @else
                                    <span class="badge bg-secondary px-3 py-2 rounded-pill opacity-75">
                                        <i class="bi bi-person-x-fill me-1"></i> Belum Diatur
                                    </span>
                                @endif
                            </td>
                            <td class="text-center py-3">
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="{{ route('class-rooms.edit', $kelas->id) }}" class="btn btn-sm btn-warning text-dark fw-bold btn-action shadow-sm px-3" style="border-radius: 8px;">
                                        <i class="bi bi-person-gear me-1"></i> Edit / Wali Kelas
                                    </a>
                                    <form id="delete-class-{{ $kelas->id }}" action="{{ route('class-rooms.destroy', $kelas->id) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="konfirmasiHapusKelas({{ $kelas->id }}, @json($kelas->name))" class="btn btn-sm btn-outline-danger fw-bold btn-action px-2" style="border-radius: 8px;" title="Hapus Kelas Kosong">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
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

<!-- Modal Tambah Kelas Baru -->
<div class="modal fade" id="addClassModal" tabindex="-1" aria-labelledby="addClassModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none;">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fw-bold text-dark" id="addClassModalLabel">
                    <i class="bi bi-building-add text-primary me-2"></i> Tambah Kelas Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('class-rooms.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Tingkat Kelas</label>
                        <select name="level" class="form-select bg-light" required>
                            <option value="X" {{ old('level') === 'X' ? 'selected' : '' }}>Kelas X</option>
                            <option value="XI" {{ old('level') === 'XI' ? 'selected' : '' }}>Kelas XI</option>
                            <option value="XII" {{ old('level') === 'XII' ? 'selected' : '' }}>Kelas XII</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Nama Kelas</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control bg-light" placeholder="Contoh: XA atau X RPL 1" maxlength="50" required>
                        <small class="text-muted">Awali dengan tingkat kelas (<code>X</code>, <code>XI</code>, atau <code>XII</code>) agar kenaikan kelas otomatis berjalan akurat.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Jurusan / Kompetensi Keahlian</label>
                        <input type="text" name="major" value="{{ old('major') }}" class="form-control bg-light" placeholder="Contoh: Teknik Komputer Jaringan" maxlength="50" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small text-secondary">Wali Kelas (Opsional)</label>
                        <select name="user_id" class="form-select bg-light">
                            <option value="">-- Belum Ada Wali Kelas --</option>
                            @foreach($availableTeachers ?? [] as $guru)
                                <option value="{{ $guru->id }}" {{ (string) old('user_id') === (string) $guru->id ? 'selected' : '' }}>
                                    {{ $guru->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pb-4 px-4">
                    <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Kelas</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function konfirmasiReset() {
        Swal.fire({
            title: 'PERINGATAN!',
            html: "Apakah Anda yakin ingin memulai Tahun Ajaran Baru?<br><br>" +
                  "<div class='text-start px-3'>" +
                  "<b>1.</b> Mengarsipkan seluruh data Absensi, Keterlambatan, Pelanggaran, dan Surat Izin tahun ini.<br>" +
                  "<b>2.</b> Memindahkan siswa aktif Kelas XII menjadi <b>Alumni</b>.<br>" +
                  "<b>3.</b> Menaikkan tingkat siswa Kelas X &rarr; XI dan XI &rarr; XII secara otomatis.<br>" +
                  "<b>4.</b> Mengosongkan penugasan Wali Kelas untuk diatur ulang.</div><br>" +
                  "<span class='text-danger fw-bold'>Pastikan Anda sudah mengunduh/mencetak laporan rekap sebelum melanjutkan!</span>",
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

    function konfirmasiHapusKelas(id, nama) {
        Swal.fire({
            title: 'Hapus Kelas ' + nama + '?',
            text: 'Hanya kelas yang tidak memiliki data siswa/alumni yang dapat dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-class-' + id).submit();
            }
        });
    }
</script>
@endsection
