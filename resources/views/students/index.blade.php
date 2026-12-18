@extends('layouts.app')

@section('content')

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
</style>

<div class="container-fluid pt-3 mb-5">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-people-fill text-primary me-2"></i> Data Siswa</h4>
            <p class="text-muted mb-0 small">Kelola informasi profil, kelas, status aktif/alumni, dan data induk siswa.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('students.cards', ['class_id' => request('class_id'), 'search' => request('search')]) }}" target="_blank" class="btn btn-dark fw-bold shadow-sm d-flex align-items-center gap-2 px-3 py-2" style="border-radius: 10px;" title="Cetak Kartu / Stiker QR Code NIS Siswa">
                <i class="bi bi-qr-code fs-5"></i> <span class="d-none d-sm-inline">Cetak Kartu QR</span>
            </a>

            @if(auth()->user()->role === 'admin')
            <a href="{{ route('students.template') }}" class="btn btn-outline-success fw-bold shadow-sm d-flex align-items-center gap-2 px-3 py-2" style="border-radius: 10px;" title="Unduh Template Excel Resmi">
                <i class="bi bi-download fs-5"></i> <span class="d-none d-sm-inline">Template Excel</span>
            </a>

            <button type="button" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#importModal" style="border-radius: 10px;">
                <i class="bi bi-file-earmark-excel-fill fs-5"></i> <span class="d-none d-sm-inline">Import Excel</span>
            </button>

            <a href="{{ route('students.create') }}" class="btn btn-primary fw-bold shadow-sm d-flex align-items-center gap-2 px-3 py-2" style="border-radius: 10px;">
                <i class="bi bi-plus-lg fs-5"></i> <span class="d-none d-sm-inline">Tambah Siswa</span>
            </a>
            @endif
        </div>
    </div>

    <!-- FILTER STATUS, KELAS, & PENCARIAN -->
    <div class="card modern-card shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('students.index') }}" method="GET" class="row g-2 align-items-center m-0">
                <div class="col-md-3">
                    <select name="status" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="aktif" {{ ($statusFilter ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Status: Siswa Aktif</option>
                        <option value="alumni" {{ ($statusFilter ?? '') === 'alumni' ? 'selected' : '' }}>Status: Alumni (Lulus)</option>
                        <option value="semua" {{ ($statusFilter ?? '') === 'semua' ? 'selected' : '' }}>Status: Semua Data</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="class_id" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        @foreach($classRooms ?? [] as $c)
                            <option value="{{ $c->id }}" {{ (string) ($classFilter ?? '') === (string) $c->id ? 'selected' : '' }}>
                                {{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control bg-light" placeholder="Cari nama atau NIS siswa..." value="{{ request('search') }}">
                        <button type="submit" class="btn btn-primary fw-bold px-4">Cari</button>
                        @if(request('search') || request('class_id') || request('status', 'aktif') !== 'aktif')
                            <a href="{{ route('students.index') }}" class="btn btn-outline-danger fw-bold px-3" title="Reset Filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- KARTU TABEL DATA SISWA -->
    <div class="card modern-card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Daftar Siswa ({{ ($statusFilter ?? 'aktif') === 'alumni' ? 'Alumni' : (($statusFilter ?? 'aktif') === 'semua' ? 'Semua' : 'Aktif') }})</h6>
            <span class="badge bg-light text-secondary border">Total: {{ $students->total() }}</span>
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
                            <th class="text-secondary">WA Orang Tua</th>
                            <th class="text-secondary">Status</th>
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
                                @if($s->gender === 'L')
                                    <span class="text-primary fw-medium"><i class="bi bi-gender-male me-1"></i> Laki-laki</span>
                                @else
                                    <span class="text-danger fw-medium"><i class="bi bi-gender-female me-1"></i> Perempuan</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $waGreeting = "Yth. Bapak/Ibu Orang Tua/Wali dari {$s->name} (Kelas " . ($s->classRoom?->name ?? '-') . "), kami dari " . ($globalAppName ?? 'SI PIKET SMK') . " ingin berkoordinasi terkait perkembangan putra/putri Bapak/Ibu.";
                                    $waUrl = $s->whatsappParentUrl($waGreeting);
                                @endphp
                                @if($waUrl)
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" title="Hubungi Orang Tua via WhatsApp">
                                        <i class="bi bi-whatsapp me-1"></i> {{ $s->parent_phone }}
                                    </a>
                                @else
                                    <span class="text-muted small fst-italic">Belum diisi</span>
                                @endif
                            </td>
                            <td>
                                @if($s->is_alumni)
                                    <span class="badge bg-secondary rounded-pill px-3">Alumni</span>
                                @else
                                    <span class="badge bg-success rounded-pill px-3">Aktif</span>
                                @endif
                            </td>
                            <td class="text-center py-2">
                                @if(auth()->user()->role === 'admin')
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
                                    <a href="{{ route('students.show', $s->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-eye-fill me-1"></i> Detail
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-search fs-1 d-block mb-3 opacity-50"></i>
                                Tidak ada data siswa yang ditemukan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($students->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $students->links() }}
            </div>
            @endif

        </div>
    </div>
</div>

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
        });
    }
</script>

@if(auth()->user()->role === 'admin')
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
                    <p class="text-muted small mb-3">Unggah file Excel (<code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code>) untuk memasukkan banyak data siswa sekaligus.</p>

                    <div class="d-flex justify-content-between align-items-center bg-light border p-3 mb-4" style="border-radius: 10px;">
                        <div class="small">
                            <div class="fw-bold text-dark">Belum punya format file?</div>
                            <div class="text-muted">Dilengkapi daftar Nama Kelas valid otomatis.</div>
                        </div>
                        <a href="{{ route('students.template') }}" class="btn btn-sm btn-outline-success fw-bold px-3 text-nowrap" style="border-radius: 8px;">
                            <i class="bi bi-download me-1"></i> Unduh Template (.xlsx)
                        </a>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary small">Pilih File Excel</label>
                        <input type="file" name="file" class="form-control form-control-lg bg-light" accept=".xlsx, .xls, .csv" required>
                    </div>

                    <div class="alert alert-info border-0 shadow-sm d-flex align-items-start mb-0" style="border-radius: 10px;">
                        <i class="bi bi-info-circle-fill fs-5 me-2 mt-1"></i>
                        <div class="small">
                            <strong>Format Wajib Baris Pertama (Header):</strong><br>
                            Kolom A: <code>nis</code> (Unik, maks 20 karakter — angka 0 di depan aman)<br>
                            Kolom B: <code>nama</code> (Nama lengkap siswa)<br>
                            Kolom C: <code>nama_kelas</code> (Isi <strong>Nama Kelas</strong> sesuai master, misal <code>XA</code>; mendukung juga header lama <code>id_kelas</code>)<br>
                            Kolom D: <code>gender</code> (Isi dengan <code>L</code> atau <code>P</code>)<br>
                            Kolom E: <code>no_hp_ortu</code> (Opsional — Nomor WA orang tua/wali)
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
@endif

@endsection
