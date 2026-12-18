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

<div class="container-fluid pt-3 mb-5">

    <div class="row align-items-center mb-4 gy-3">
        <div class="col-md-7 col-lg-8">
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-clock-history text-warning me-2"></i> Data Keterlambatan Siswa</h4>
            <p class="text-muted mb-0 small">Kelola catatan keterlambatan siswa dan cetak Surat Izin Masuk Kelas (Dispensasi).</p>
        </div>
        <div class="col-md-5 col-lg-4 d-flex justify-content-md-end">
            <a href="{{ route('latenesses.create') }}" class="btn btn-warning text-dark fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 px-4 py-2 flex-grow-1 flex-md-grow-0" style="border-radius: 10px;">
                <i class="bi bi-plus-lg fs-5"></i> Catat Siswa Terlambat
            </a>
        </div>
    </div>

    <div class="card modern-card shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('latenesses.index') }}" method="GET" class="row g-2 align-items-center m-0">
                <div class="col-md-4">
                    <input type="date" name="date" class="form-control bg-light" value="{{ request('date') }}">
                </div>
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control bg-light" placeholder="Cari nama atau NIS siswa..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold flex-grow-1"><i class="bi bi-search me-1"></i> Filter</button>
                    @if(request('date') || request('search'))
                        <a href="{{ route('latenesses.index') }}" class="btn btn-outline-secondary fw-bold">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Riwayat Keterlambatan Tahun Berjalan</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tanggal</th>
                            <th class="text-secondary">Nama Siswa</th>
                            <th class="text-secondary">Kelas</th>
                            <th class="text-secondary">Jam Datang</th>
                            <th class="text-secondary">Alasan</th>
                            <th class="text-secondary">Petugas</th>
                            <th class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($latenesses as $l)
                        <tr class="border-bottom border-light {{ session('highlight_id') == $l->id ? 'table-success' : '' }}">
                            <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($l->date)->format('d-m-Y') }}</td>
                            <td>
                                @if($l->student)
                                    <a href="{{ route('students.show', $l->student->id) }}" class="student-link fw-bold">{{ $l->student->name }}</a>
                                @else
                                    <span class="text-muted fst-italic">Siswa Dihapus</span>
                                @endif
                            </td>
                            <td><span class="badge bg-info text-dark rounded-pill px-3">{{ $l->student?->classRoom?->name ?? '-' }}</span></td>
                            <td><span class="text-danger fw-bold">{{ \Carbon\Carbon::parse($l->time_in)->format('H:i') }} WIB</span></td>
                            <td class="text-wrap" style="max-width: 260px;">{{ $l->reason }}</td>
                            <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $l->handler?->name ?? '-' }}</small></td>
                            <td class="text-center py-2">
                                @php
                                    $waMsg = $l->student
                                        ? "Yth. Bapak/Ibu Orang Tua/Wali dari *{$l->student->name}* (Kelas *" . ($l->student->classRoom?->name ?? '-') . "*), kami dari *" . ($globalAppName ?? 'SI PIKET SMK') . "* menginformasikan bahwa pada tanggal *" . \Carbon\Carbon::parse($l->date)->format('d-m-Y') . "* putra/putri Bapak/Ibu tercatat hadir terlambat pukul *" . \Carbon\Carbon::parse($l->time_in)->format('H:i') . " WIB* dengan keterangan: _{$l->reason}_. Mohon kerja samanya dalam pembinaan kedisiplinan waktu hadir. Terima kasih."
                                        : '';
                                    $waUrl = $l->student?->whatsappParentUrl($waMsg);
                                @endphp
                                <div class="d-flex justify-content-center gap-2">
                                    @if($waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success fw-bold btn-action shadow-sm px-2" title="Kirim Notifikasi WA ke Orang Tua">
                                            <i class="bi bi-whatsapp"></i><span class="d-none d-lg-inline ms-1">WA Ortu</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('latenesses.print', $l->id) }}" target="_blank" class="btn btn-sm btn-success fw-bold btn-action shadow-sm px-3">
                                        <i class="bi bi-printer-fill me-1"></i> Cetak Surat
                                    </a>
                                    <form id="delete-lateness-{{ $l->id }}" action="{{ route('latenesses.destroy', $l->id) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="konfirmasiHapus({{ $l->id }})" class="btn btn-sm btn-danger btn-action shadow-sm px-2" title="Hapus Catatan">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-clock-history fs-1 d-block mb-3 opacity-50"></i>
                                Belum ada catatan keterlambatan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($latenesses->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $latenesses->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

<script>
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Hapus Catatan Keterlambatan?',
            text: "Data yang salah input ini akan dihapus permanen.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-lateness-' + id).submit();
            }
        });
    }
</script>
@endsection
