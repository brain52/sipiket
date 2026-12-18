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
</style>

<div class="container-fluid pt-3 mb-5">

    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-journal-text text-primary me-2"></i> Buku Tamu Sekolah</h4>
        <p class="text-muted mb-0 small">Catat identitas, instansi asal, nomor kontak, dan keperluan tamu yang berkunjung.</p>
    </div>

    <div class="card modern-card shadow-sm mb-4">
        <div class="card-header">
            <h6 class="mb-0 fw-bold text-primary"><i class="bi bi-person-plus-fill me-2"></i> Input Tamu Baru</h6>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('guest_books.store') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-secondary">Nama Tamu <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control bg-light" placeholder="Nama lengkap" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-secondary">Instansi / Asal</label>
                    <input type="text" name="institution" value="{{ old('institution') }}" class="form-control bg-light" placeholder="Contoh: Wali Murid">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-secondary">No. HP / WA</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="form-control bg-light" placeholder="08xxxxxxxxxx">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-secondary">Bertemu Siapa <span class="text-danger">*</span></label>
                    <input type="text" name="visited_person" value="{{ old('visited_person') }}" class="form-control bg-light" placeholder="Guru / Staf" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-secondary">Keperluan <span class="text-danger">*</span></label>
                    <input type="text" name="purpose" value="{{ old('purpose') }}" class="form-control bg-light" placeholder="Keperluan kunjungan" required>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-success fw-bold"><i class="bi bi-floppy-fill"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Riwayat Kunjungan Tamu</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Waktu Kunjungan</th>
                            <th class="text-secondary">Nama Tamu</th>
                            <th class="text-secondary">Instansi / Asal</th>
                            <th class="text-secondary">No. HP</th>
                            <th class="text-secondary">Keperluan</th>
                            <th class="text-secondary">Bertemu Dengan</th>
                            <th class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($guests as $g)
                        <tr class="border-bottom border-light">
                            <td class="ps-4 text-secondary">{{ $g->created_at?->format('d/m/Y H:i') }} WIB</td>
                            <td class="fw-bold text-dark">{{ $g->name }}</td>
                            <td>{{ $g->institution ?: '-' }}</td>
                            <td>{{ $g->phone ?: '-' }}</td>
                            <td class="text-wrap" style="max-width: 240px;">{{ $g->purpose }}</td>
                            <td><span class="badge bg-info text-dark rounded-pill px-3">{{ $g->visited_person }}</span></td>
                            <td class="text-center py-2">
                                <form id="delete-guest-{{ $g->id }}" action="{{ route('guest_books.destroy', $g->id) }}" method="POST" class="m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" onclick="konfirmasiHapus({{ $g->id }})" class="btn btn-sm btn-outline-danger px-2" title="Hapus Tamu">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-1 d-block mb-3 opacity-50"></i>
                                Belum ada data kunjungan tamu yang tercatat.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($guests->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $guests->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

<script>
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Hapus Data Tamu?',
            text: "Data kunjungan tamu ini akan dihapus permanen.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-guest-' + id).submit();
            }
        });
    }
</script>
@endsection
