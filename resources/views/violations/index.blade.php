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
    .student-link {
        color: #0d6efd;
        text-decoration: none;
    }
    .student-link:hover {
        text-decoration: underline;
    }
    .btn-action {
        border-radius: 8px;
    }
</style>

@php
    $canDeleteViolation = in_array(auth()->user()->role, ['admin', 'piket']);
@endphp

<div class="container-fluid pt-3 mb-5">

    <div class="row align-items-center mb-4 gy-3">
        <div class="col-md-7 col-lg-8">
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-shield-exclamation text-danger me-2"></i> Data Pelanggaran Siswa</h4>
            <p class="text-muted mb-0 small">Pantau riwayat pelanggaran tata tertib siswa pada tahun ajaran berjalan.</p>
        </div>
        <div class="col-md-5 col-lg-4 d-flex justify-content-md-end">
            <a href="{{ route('violations.create') }}" class="btn btn-danger fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 px-4 py-2 flex-grow-1 flex-md-grow-0" style="border-radius: 10px;">
                <i class="bi bi-plus-lg fs-5"></i> Catat Pelanggaran
            </a>
        </div>
    </div>

    <div class="card modern-card shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('violations.index') }}" method="GET" class="row g-2 align-items-center m-0">
                <div class="col-md-4">
                    <input type="date" name="date" class="form-control bg-light" value="{{ request('date') }}">
                </div>
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control bg-light" placeholder="Cari nama atau NIS siswa..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold flex-grow-1"><i class="bi bi-search me-1"></i> Filter</button>
                    @if(request('date') || request('search'))
                        <a href="{{ route('violations.index') }}" class="btn btn-outline-secondary fw-bold">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Riwayat Pelanggaran Tata Tertib</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tanggal</th>
                            <th class="text-secondary">Nama Siswa</th>
                            <th class="text-secondary">Kelas</th>
                            <th class="text-secondary">Bentuk Pelanggaran & Tindakan</th>
                            @if($showViolationPoints ?? false)
                                <th class="text-center text-secondary">Poin</th>
                            @endif
                            <th class="text-secondary">Dicatat Oleh</th>
                            <th class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($violations as $v)
                        <tr class="border-bottom border-light">
                            <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($v->date)->format('d-m-Y') }}</td>
                            <td>
                                @if($v->student)
                                    <a href="{{ route('students.show', $v->student->id) }}" class="student-link fw-bold">{{ $v->student->name }}</a>
                                @else
                                    <span class="text-muted fst-italic">Siswa Dihapus</span>
                                @endif
                            </td>
                            <td><span class="badge bg-info text-dark rounded-pill px-3">{{ $v->student?->classRoom?->name ?? '-' }}</span></td>
                            <td class="text-wrap text-danger fw-medium" style="min-width: 260px; max-width: 420px;">{{ $v->violation_type }}</td>
                            @if($showViolationPoints ?? false)
                                <td class="text-center"><span class="badge bg-danger rounded-pill px-3">+{{ (int) $v->points }}</span></td>
                            @endif
                            <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $v->handler?->name ?? '-' }}</small></td>
                            <td class="text-center py-2">
                                @php
                                    $waViolMsg = $v->student
                                        ? "Yth. Bapak/Ibu Orang Tua/Wali dari *{$v->student->name}* (Kelas *" . ($v->student->classRoom?->name ?? '-') . "*), kami dari *" . ($globalAppName ?? 'SI PIKET SMK') . "* menginformasikan adanya catatan pembinaan tata tertib pada tanggal *" . \Carbon\Carbon::parse($v->date)->format('d-m-Y') . "*: _{$v->violation_type}_. Mohon kerja sama Bapak/Ibu dalam pembinaan bersama. Terima kasih."
                                        : '';
                                    $waViolUrl = $v->student?->whatsappParentUrl($waViolMsg);
                                @endphp
                                <div class="d-flex justify-content-center align-items-center gap-2">
                                    @if($waViolUrl)
                                        <a href="{{ $waViolUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success btn-action shadow-sm px-2 fw-bold" title="Kirim Info WA ke Orang Tua">
                                            <i class="bi bi-whatsapp"></i><span class="d-none d-lg-inline ms-1">WA Ortu</span>
                                        </a>
                                    @elseif(!$canDeleteViolation)
                                        <span class="text-muted small fst-italic">-</span>
                                    @endif

                                    @if($canDeleteViolation)
                                        <form id="delete-violation-{{ $v->id }}" action="{{ route('violations.destroy', $v->id) }}" method="POST" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" onclick="konfirmasiHapus({{ $v->id }})" class="btn btn-sm btn-danger btn-action shadow-sm px-2 px-md-3" title="Hapus Pelanggaran">
                                                <i class="bi bi-trash-fill"></i><span class="d-none d-md-inline ms-1 fw-bold">Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ ($showViolationPoints ?? false) ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check fs-1 d-block mb-3 opacity-50"></i>
                                Belum ada catatan pelanggaran tata tertib.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($violations->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $violations->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

@if($canDeleteViolation)
<script>
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Hapus Catatan Pelanggaran?',
            text: "Catatan pelanggaran ini akan dihapus permanen.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-violation-' + id).submit();
            }
        });
    }
</script>
@endif
@endsection
