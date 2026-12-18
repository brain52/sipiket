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

@php
    $canDeleteAbsence = in_array(auth()->user()->role, ['admin', 'piket']);
@endphp

<div class="container-fluid pt-3 mb-5">

    <div class="row align-items-center mb-4 gy-3">
        <div class="col-md-7 col-lg-8">
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-journal-x text-danger me-2"></i> Riwayat Ketidakhadiran Siswa</h4>
            <p class="text-muted mb-0 small">Pantau dan kelola data siswa aktif yang sakit, izin, atau alpa pada tahun ajaran berjalan.</p>
        </div>

        <div class="col-md-5 col-lg-4 d-flex justify-content-md-end">
            <a href="{{ route('absences.create') }}" class="btn btn-danger fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 px-4 py-2 flex-grow-1 flex-md-grow-0" style="border-radius: 10px;">
                <i class="bi bi-plus-lg fs-5"></i> Input / Edit Absensi Kelas
            </a>
        </div>
    </div>

    <!-- FILTER TANGGAL & KELAS -->
    <div class="card modern-card shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('absences.index') }}" method="GET" class="row g-2 align-items-center m-0">
                <div class="col-md-4">
                    <input type="date" name="date" class="form-control bg-light" value="{{ request('date') }}">
                </div>
                <div class="col-md-5">
                    <select name="class_id" class="form-select bg-light">
                        <option value="">-- Semua Kelas --</option>
                        @foreach($classRooms ?? [] as $c)
                            <option value="{{ $c->id }}" {{ (string) request('class_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                    @if(request('date') || request('class_id'))
                        <a href="{{ route('absences.index') }}" class="btn btn-outline-secondary fw-bold">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- KARTU TABEL DATA -->
    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Daftar Riwayat Ketidakhadiran</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tanggal</th>
                            <th class="text-secondary">Nama Siswa</th>
                            <th class="text-secondary">Kelas</th>
                            <th class="text-secondary">Status</th>
                            <th class="text-secondary">Keterangan</th>
                            <th class="text-secondary">Dicatat Oleh</th>
                            <th class="text-center text-secondary">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($absences as $a)
                        <tr class="border-bottom border-light">
                            <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($a->date)->format('d-m-Y') }}</td>

                            <td>
                                @if($a->student)
                                    <a href="{{ route('students.show', $a->student->id) }}" class="student-link fw-bold" title="Lihat Profil">
                                        {{ $a->student->name }}
                                    </a>
                                @else
                                    <span class="text-muted fw-bold fst-italic">Siswa Dihapus</span>
                                @endif
                            </td>

                            <td>
                                <span class="badge bg-info text-dark rounded-pill px-3 shadow-sm">
                                    {{ $a->student?->classRoom?->name ?? '-' }}
                                </span>
                            </td>

                            <td>
                                @if(strcasecmp($a->status, 'Sakit') === 0)
                                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-thermometer-half me-1"></i> Sakit</span>
                                @elseif(strcasecmp($a->status, 'Izin') === 0)
                                    <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-envelope-paper me-1"></i> Izin</span>
                                @else
                                    <span class="badge bg-danger px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-x-circle me-1"></i> Alpa</span>
                                @endif
                            </td>

                            <td class="text-muted">{{ $a->notes ?? '-' }}</td>

                            <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $a->handler?->name ?? 'Sistem' }}</small></td>

                            <td class="text-center py-2">
                                @php
                                    $waAbsenceMsg = $a->student
                                        ? "Yth. Bapak/Ibu Orang Tua/Wali dari *{$a->student->name}* (Kelas *" . ($a->student->classRoom?->name ?? '-') . "*), kami dari *" . ($globalAppName ?? 'SI PIKET SMK') . "* menginformasikan bahwa pada tanggal *" . \Carbon\Carbon::parse($a->date)->format('d-m-Y') . "* putra/putri Bapak/Ibu tercatat tidak hadir di sekolah dengan status *" . ucfirst(strtolower($a->status)) . "*" . ($a->notes ? " (Keterangan: _{$a->notes}_)" : "") . ". Terima kasih atas perhatian dan kerja samanya."
                                        : '';
                                    $waAbsenceUrl = $a->student?->whatsappParentUrl($waAbsenceMsg);
                                @endphp
                                <div class="d-flex justify-content-center align-items-center gap-2">
                                    @if($waAbsenceUrl)
                                        <a href="{{ $waAbsenceUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success btn-action shadow-sm px-2 px-md-3 fw-bold" title="Kirim Info WA ke Orang Tua">
                                            <i class="bi bi-whatsapp"></i><span class="d-none d-md-inline ms-1">WA Ortu</span>
                                        </a>
                                    @elseif(!$canDeleteAbsence)
                                        <span class="text-muted small fst-italic">-</span>
                                    @endif

                                    @if($canDeleteAbsence)
                                        <form id="delete-form-{{ $a->id }}" action="{{ route('absences.destroy', $a->id) }}" method="POST" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-sm btn-danger btn-action shadow-sm px-2 px-md-3" onclick="konfirmasiHapus({{ $a->id }})" title="Hapus Data">
                                                <i class="bi bi-trash-fill"></i><span class="d-none d-md-inline ms-1 fw-bold">Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-check fs-1 d-block mb-3 opacity-50"></i>
                                Tidak ada data ketidakhadiran yang tercatat.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($absences->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $absences->links() }}
            </div>
            @endif

        </div>
    </div>
</div>

@if($canDeleteAbsence)
<script>
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Hapus Catatan?',
            text: "Data ketidakhadiran ini akan dihapus secara permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + id).submit();
            }
        });
    }
</script>
@endif
@endsection
