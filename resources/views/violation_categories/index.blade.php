@extends('layouts.app')

@section('content')

<style>
    .modern-card {
        border-radius: 15px;
        border: none;
        box-shadow: 0 4px 6px rgba(0,0,0,0.04);
    }
    .modern-card .card-header {
        background-color: #ffffff;
        border-bottom: 2px solid #f1f5f9;
        padding: 1.25rem 1.5rem 1rem 1.5rem;
        border-radius: 15px 15px 0 0;
    }
    .btn-action {
        border-radius: 8px;
    }
</style>

<div class="container-fluid pt-3 mb-5">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-journal-check text-danger me-2"></i> Master Jenis Tata Tertib & Bobot Poin</h4>
            <p class="text-muted mb-0 small">Kelola daftar kategori pelanggaran standar untuk memudahkan pencatatan guru piket dan perhitungan poin pembinaan.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('settings.index') }}" class="btn btn-outline-primary fw-bold shadow-sm px-3 py-2" style="border-radius: 10px;">
                <i class="bi bi-sliders me-1"></i> Atur Ambang Sanksi & Tampilan Poin
            </a>
            <button type="button" class="btn btn-danger fw-bold shadow-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#addCategoryModal" style="border-radius: 10px;">
                <i class="bi bi-plus-lg me-1"></i> Tambah Tata Tertib
            </button>
        </div>
    </div>

    <!-- INFO STATUS TAMPILAN POIN -->
    <div class="alert {{ ($showViolationPoints ?? false) ? 'alert-success' : 'alert-warning' }} border-0 shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4" style="border-radius: 12px;">
        <div class="small">
            <i class="bi {{ ($showViolationPoints ?? false) ? 'bi-eye-fill' : 'bi-eye-slash-fill' }} me-2 fs-6"></i>
            Status Tampilan Poin & Ambang Sanksi (SP1/SP2/SP3/BK) saat ini:
            <strong>{{ ($showViolationPoints ?? false) ? 'AKTIF (Ditampilkan di Profil Siswa, Laporan & Rapor PDF)' : 'DISEMBUNYIKAN (Bobot poin tetap tersimpan di database, namun disembunyikan dari tampilan & PDF)' }}</strong>.
        </div>
        <a href="{{ route('settings.index') }}" class="btn btn-sm {{ ($showViolationPoints ?? false) ? 'btn-success' : 'btn-warning text-dark' }} fw-bold rounded-pill px-3">
            Ubah di Pengaturan
        </a>
    </div>

    <div class="card modern-card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold"><i class="bi bi-list-check text-secondary me-2"></i> Daftar Kategori Pelanggaran Tata Tertib</h6>
            <span class="badge bg-light text-secondary border">Total: {{ $categories->count() }} Kategori</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tingkat</th>
                            <th class="text-secondary">Jenis Pelanggaran</th>
                            <th class="text-center text-secondary">Bobot Poin</th>
                            <th class="text-secondary">Tindakan / Pembinaan Standar</th>
                            <th class="text-center text-secondary">Status</th>
                            <th class="text-center text-secondary">Tercatat</th>
                            <th class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $cat)
                        <tr class="border-bottom border-light">
                            <td class="ps-4">
                                @if($cat->level === 'Berat')
                                    <span class="badge bg-danger rounded-pill px-3">Berat</span>
                                @elseif($cat->level === 'Sedang')
                                    <span class="badge bg-warning text-dark rounded-pill px-3">Sedang</span>
                                @else
                                    <span class="badge bg-info text-dark rounded-pill px-3">Ringan</span>
                                @endif
                            </td>
                            <td class="fw-bold text-dark text-wrap" style="min-width: 220px;">{{ $cat->name }}</td>
                            <td class="text-center">
                                <span class="badge bg-dark rounded-pill px-3">+{{ $cat->points }} Poin</span>
                            </td>
                            <td class="text-muted text-wrap" style="max-width: 300px;"><small>{{ $cat->default_action ?: '-' }}</small></td>
                            <td class="text-center">
                                @if($cat->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center text-secondary small fw-bold">{{ $cat->violations_count }}x</td>
                            <td class="text-center py-2">
                                <div class="d-flex justify-content-center gap-2">
                                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold btn-action shadow-sm px-2 px-md-3" data-bs-toggle="modal" data-bs-target="#editCatModal-{{ $cat->id }}">
                                        <i class="bi bi-pencil-square"></i><span class="d-none d-md-inline ms-1">Edit</span>
                                    </button>
                                    <form id="del-cat-{{ $cat->id }}" action="{{ route('violation-categories.destroy', $cat->id) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="hapusKategori({{ $cat->id }})" class="btn btn-sm btn-danger btn-action shadow-sm px-2" title="Hapus">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                Belum ada data master tata tertib.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH KATEGORI -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none;">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill text-danger me-2"></i> Tambah Jenis Tata Tertib</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('violation-categories.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Nama Jenis Pelanggaran</label>
                        <input type="text" name="name" class="form-control bg-light" maxlength="150" placeholder="Contoh: Tidak Memakai Sepatu Hitam" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">Tingkat Pelanggaran</label>
                            <select name="level" class="form-select bg-light" required>
                                <option value="Ringan">Ringan</option>
                                <option value="Sedang">Sedang</option>
                                <option value="Berat">Berat</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">Bobot Poin</label>
                            <input type="number" name="points" class="form-control bg-light" value="0" min="0" max="500" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small text-secondary">Tindakan / Pembinaan Standar (Opsional)</label>
                        <input type="text" name="default_action" class="form-control bg-light" maxlength="255" placeholder="Contoh: Teguran lisan dan pembinaan wali kelas">
                    </div>
                </div>
                <div class="modal-footer border-top-0 pb-4 px-4">
                    <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-bold px-4">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT KATEGORI -->
@foreach($categories as $cat)
<div class="modal fade" id="editCatModal-{{ $cat->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none;">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i> Edit Jenis Tata Tertib</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('violation-categories.update', $cat->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Nama Jenis Pelanggaran</label>
                        <input type="text" name="name" class="form-control bg-light" value="{{ $cat->name }}" maxlength="150" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">Tingkat Pelanggaran</label>
                            <select name="level" class="form-select bg-light" required>
                                <option value="Ringan" {{ $cat->level === 'Ringan' ? 'selected' : '' }}>Ringan</option>
                                <option value="Sedang" {{ $cat->level === 'Sedang' ? 'selected' : '' }}>Sedang</option>
                                <option value="Berat" {{ $cat->level === 'Berat' ? 'selected' : '' }}>Berat</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">Bobot Poin</label>
                            <input type="number" name="points" class="form-control bg-light" value="{{ $cat->points }}" min="0" max="500" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Tindakan / Pembinaan Standar</label>
                        <input type="text" name="default_action" class="form-control bg-light" value="{{ $cat->default_action }}" maxlength="255">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small text-secondary">Status Pilihan di Form Guru</label>
                        <select name="is_active" class="form-select bg-light">
                            <option value="1" {{ $cat->is_active ? 'selected' : '' }}>Aktif (Muncul di Form Pelanggaran)</option>
                            <option value="0" {{ !$cat->is_active ? 'selected' : '' }}>Nonaktif (Disembunyikan)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pb-4 px-4">
                    <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold px-4">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<script>
    function hapusKategori(id) {
        Swal.fire({
            title: 'Hapus Jenis Tata Tertib?',
            text: 'Riwayat pelanggaran siswa yang sudah pernah dicatat tetap aman dan tidak ikut terhapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('del-cat-' + id).submit();
            }
        });
    }
</script>
@endsection
