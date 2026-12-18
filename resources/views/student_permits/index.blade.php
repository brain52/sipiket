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
    .student-link {
        color: #0d6efd;
        text-decoration: none;
    }
    .student-link:hover {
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

    <div class="row align-items-center mb-4 gy-3">
        <div class="col-md-7 col-lg-8">
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-envelope-paper-fill text-primary me-2"></i> Riwayat Izin Siswa</h4>
            <p class="text-muted mb-0 small">Kelola data, konfirmasi jam kembali, dan cetak surat izin keluar sebentar atau pulang cepat siswa.</p>
        </div>

        <div class="col-md-5 col-lg-4 d-flex justify-content-md-end">
            <a href="{{ route('student_permits.create') }}" class="btn btn-primary fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 px-4 py-2 flex-grow-1 flex-md-grow-0" style="border-radius: 10px;">
                <i class="bi bi-plus-lg fs-5"></i> Buat Surat Izin
            </a>
        </div>
    </div>

    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Daftar Surat Izin Tahun Berjalan</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tanggal</th>
                            <th class="text-secondary">Nama Siswa</th>
                            <th class="text-secondary">Jenis Izin</th>
                            <th class="text-secondary">Alasan</th>
                            <th class="text-secondary">Waktu Keluar & Kembali</th>
                            <th class="text-secondary">Petugas</th>
                            <th class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($permits as $permit)
                        <tr class="border-bottom border-light {{ session('highlight_id') == $permit->id ? 'table-success' : '' }}">
                            <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($permit->created_at)->format('d-m-Y') }}</td>

                            <td>
                                @if($permit->student)
                                    <a href="{{ route('students.show', $permit->student->id) }}" class="student-link fw-bold d-block" title="Lihat Profil">
                                        {{ $permit->student->name }}
                                    </a>
                                    <span class="badge bg-info text-dark rounded-pill px-2 mt-1 shadow-sm" style="font-size: 0.7rem;">
                                        {{ $permit->student->classRoom?->name ?? '-' }}
                                    </span>
                                @else
                                    <span class="text-muted fw-bold fst-italic">Siswa Dihapus</span>
                                @endif
                            </td>

                            <td>
                                @if($permit->type === 'keluar_sebentar')
                                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-door-open-fill me-1"></i> Keluar Sebentar</span>
                                @else
                                    <span class="badge bg-danger px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-house-door-fill me-1"></i> Pulang Cepat</span>
                                @endif
                            </td>

                            <td class="text-wrap" style="max-width: 200px;">
                                <span class="text-muted d-block text-truncate" title="{{ $permit->reason }}">{{ $permit->reason }}</span>
                            </td>

                            <td>
                                <span class="fw-bold text-danger"><i class="bi bi-box-arrow-right me-1"></i> {{ \Carbon\Carbon::parse($permit->leave_time)->format('H:i') }} WIB</span>
                                @if($permit->type === 'keluar_sebentar')
                                    @if($permit->return_time)
                                        <br><span class="fw-bold text-success small mt-1 d-block"><i class="bi bi-box-arrow-in-right me-1"></i> Kembali: {{ \Carbon\Carbon::parse($permit->return_time)->format('H:i') }} WIB</span>
                                    @else
                                        <br><span class="badge bg-warning text-dark mt-1">Belum Kembali</span>
                                    @endif
                                @endif
                            </td>

                            <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $permit->handler?->name ?? 'Sistem' }}</small></td>

                            <td class="text-center py-2">
                                @php
                                    $jenisIzinLabel = $permit->type === 'pulang_cepat' ? 'Pulang Cepat' : 'Keluar Sebentar';
                                    $waPermitMsg = $permit->student
                                        ? "Yth. Bapak/Ibu Orang Tua/Wali dari *{$permit->student->name}* (Kelas *" . ($permit->student->classRoom?->name ?? '-') . "*), kami dari *" . ($globalAppName ?? 'SI PIKET SMK') . "* memberitahukan bahwa putra/putri Bapak/Ibu telah diberikan Surat Izin *{$jenisIzinLabel}* pada tanggal *" . \Carbon\Carbon::parse($permit->created_at)->format('d-m-Y') . "* pukul *" . \Carbon\Carbon::parse($permit->leave_time)->format('H:i') . " WIB* dengan alasan: _{$permit->reason}_. Terima kasih."
                                        : '';
                                    $waPermitUrl = $permit->student?->whatsappParentUrl($waPermitMsg);
                                @endphp
                                <div class="d-flex justify-content-center gap-2">
                                    @if($waPermitUrl)
                                        <a href="{{ $waPermitUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success fw-bold btn-action shadow-sm px-2" title="Kirim Notifikasi WA Izin ke Orang Tua">
                                            <i class="bi bi-whatsapp"></i><span class="d-none d-lg-inline ms-1">WA Ortu</span>
                                        </a>
                                    @endif

                                    @if($permit->type === 'keluar_sebentar' && !$permit->return_time)
                                        <form action="{{ route('student_permits.return', $permit->id) }}" method="POST" class="m-0">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-primary fw-bold btn-action shadow-sm" title="Catat Siswa Sudah Kembali">
                                                <i class="bi bi-check2-circle me-1"></i> Kembali
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('student_permits.print', $permit->id) }}" target="_blank" class="btn btn-sm btn-success fw-bold btn-action shadow-sm px-3" title="Cetak Surat Izin">
                                        <i class="bi bi-printer-fill me-1"></i> Cetak
                                    </a>

                                    <form id="delete-permit-{{ $permit->id }}" action="{{ route('student_permits.destroy', $permit->id) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="konfirmasiHapus({{ $permit->id }})" class="btn btn-sm btn-danger btn-action shadow-sm px-2" title="Hapus Izin">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-envelope-x fs-1 d-block mb-3 opacity-50"></i>
                                Belum ada riwayat surat izin yang tercatat.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($permits->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $permits->links() }}
            </div>
            @endif

        </div>
    </div>
</div>

<script>
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Hapus Surat Izin?',
            text: "Data surat izin ini akan dihapus permanen.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-permit-' + id).submit();
            }
        });
    }
</script>
@endsection
