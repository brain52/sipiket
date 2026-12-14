@extends('layouts.app')

@section('content')

<!-- === CSS KHUSUS PROFIL === -->
<style>
    .widget-card {
        border-radius: 15px;
        overflow: hidden;
        position: relative;
        transition: all 0.3s ease-in-out;
        border: none;
    }
    .widget-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.12) !important;
    }
    .widget-icon {
        position: absolute;
        right: -10px;
        bottom: -20px;
        font-size: 6rem;
        opacity: 0.15;
        transform: rotate(-15deg);
        transition: all 0.3s ease-in-out;
        pointer-events: none;
    }
    .widget-card:hover .widget-icon {
        transform: rotate(0deg) scale(1.1);
        opacity: 0.25;
    }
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
    .empty-state-icon {
        opacity: 0.5;
        margin-bottom: 8px;
    }
</style>

<div class="container-fluid pt-2">
    
    <!-- HEADER & TOMBOL AKSI -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h4 class="fw-bold text-dark m-0"><i class="bi bi-person-lines-fill text-primary me-2"></i> Profil Kedisiplinan Siswa</h4>
        
        <div class="d-flex gap-2">
            <a href="{{ route('students.export_pdf', $student->id) }}" class="btn btn-success fw-bold shadow-sm">
                <i class="bi bi-printer-fill me-1"></i> Cetak Laporan
            </a>
            <!-- === UBAH BAGIAN TOMBOL KEMBALI INI === -->
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary fw-bold shadow-sm bg-white">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <!-- KARTU PROFIL UTAMA -->
    <div class="card modern-card mb-4 shadow-sm">
        <div class="card-body p-4 d-flex align-items-center gap-4 flex-wrap">
            <div class="bg-light rounded-circle d-flex justify-content-center align-items-center shadow-sm text-secondary" style="width: 90px; height: 90px; font-size: 3.5rem;">
                <i class="bi bi-person-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1">{{ $student->name }}</h4>
                <p class="text-muted mb-2">NIS: {{ $student->nis }} | Jenis Kelamin: {{ $student->gender == 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
                <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm fs-6">
                    <i class="bi bi-building me-1"></i> {{ $student->classRoom?->name ?? 'Belum ada kelas' }}
                </span>
            </div>
        </div>
    </div>

    <!-- KARTU STATISTIK -->
    <div class="row g-3 mb-4">
        <!-- Terlambat -->
        <div class="col-md-4">
            <div class="card widget-card shadow-sm h-100 bg-warning">
                <div class="card-body p-4 text-dark">
                    <h6 class="fw-bold mb-1" style="opacity: 0.7;">Total Terlambat</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $student->latenesses_count }} <small class="fs-5">Kali</small></h2>
                    <i class="bi bi-hourglass-split widget-icon text-dark"></i>
                </div>
            </div>
        </div>
        <!-- Pelanggaran -->
        <div class="col-md-4">
            <div class="card widget-card shadow-sm h-100 bg-danger">
                <div class="card-body p-4 text-white">
                    <h6 class="fw-bold mb-1" style="color: #fca5a5;">Total Pelanggaran</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $student->violations_count }} <small class="fs-5">Kali</small></h2>
                    <i class="bi bi-exclamation-octagon-fill widget-icon text-white"></i>
                </div>
            </div>
        </div>
        <!-- Tidak Hadir -->
        <div class="col-md-4">
            <div class="card widget-card shadow-sm h-100" style="background-color: #64748b;">
                <div class="card-body p-4 text-white">
                    <h6 class="fw-bold mb-1" style="color: #cbd5e1;">Total Tidak Hadir</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $student->absences_count }} <small class="fs-5">Hari</small></h2>
                    <i class="bi bi-person-dash-fill widget-icon text-white"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- RIWAYAT KETERLAMBATAN & ABSENSI -->
    <div class="row g-4 mb-4">
        
        <!-- Riwayat Keterlambatan -->
        <div class="col-md-6">
            <div class="card modern-card shadow-sm h-100">
                <div class="card-header">
                    <h6 class="mb-0 fw-bold text-warning"><i class="bi bi-clock-history text-dark me-2"></i> Riwayat Keterlambatan</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Tanggal</th>
                                    <th>Menit Telat</th>
                                    <th>Petugas</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($student->latenesses as $l)
                                <tr>
                                    <td class="ps-4">{{ \Carbon\Carbon::parse($l->date)->format('d/m/Y') }}</td>
                                    <td><span class="badge bg-warning text-dark">{{ $l->late_minutes }} Menit</span></td>
                                    <td><small>{{ $l->handler->name ?? '-' }}</small></td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted bg-light">
                                        <i class="bi bi-check2-circle text-success fs-1 d-block empty-state-icon"></i>
                                        Siswa ini bersih dari catatan keterlambatan.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Absensi -->
        <div class="col-md-6">
            <div class="card modern-card shadow-sm h-100">
                <div class="card-header">
                    <h6 class="mb-0 fw-bold text-secondary"><i class="bi bi-calendar-check-fill me-2"></i> Riwayat Absensi</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Tanggal</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($student->absences as $a)
                                <tr>
                                    <td class="ps-4">{{ \Carbon\Carbon::parse($a->date)->format('d/m/Y') }}</td>
                                    <td>
                                        <span class="badge {{ $a->status == 'Sakit' ? 'bg-warning text-dark' : ($a->status == 'Izin' ? 'bg-primary' : 'bg-danger') }}">
                                            {{ $a->status }}
                                        </span>
                                    </td>
                                    <td><small>{{ $a->notes ?? '-' }}</small></td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted bg-light">
                                        <i class="bi bi-check2-circle text-success fs-1 d-block empty-state-icon"></i>
                                        Siswa ini selalu hadir (100% Kehadiran).
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RIWAYAT PELANGGARAN -->
    <div class="card modern-card shadow-sm mb-4">
        <div class="card-header">
            <h6 class="mb-0 fw-bold text-danger"><i class="bi bi-shield-exclamation me-2"></i> Riwayat Pelanggaran</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Jenis Pelanggaran</th>
                            <th>Poin</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($student->violations as $v)
                        <tr>
                            <td class="ps-4">{{ \Carbon\Carbon::parse($v->date)->format('d/m/Y') }}</td>
                            <td class="text-danger fw-bold">{{ $v->violation_type }}</td>
                            <td><span class="badge bg-danger rounded-pill">+{{ $v->points }}</span></td>
                            <td><small>{{ $v->handler->name ?? '-' }}</small></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted bg-light">
                                <i class="bi bi-emoji-smile text-success fs-1 d-block empty-state-icon"></i>
                                Luar biasa! Siswa ini bersih dari pelanggaran tata tertib.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- RIWAYAT IZIN KELUAR/PULANG -->
    <div class="card modern-card shadow-sm mb-5">
        <div class="card-header">
            <h6 class="mb-0 fw-bold text-info"><i class="bi bi-door-open-fill me-2"></i> Riwayat Izin Keluar/Pulang</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th class="text-center">Jenis Izin</th>
                            <th class="text-center">Jam Keluar</th>
                            <th class="text-center">Jam Kembali</th>
                            <th>Alasan</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($student->studentPermits ?? [] as $permit)
                        <tr>
                            <td class="ps-4">{{ \Carbon\Carbon::parse($permit->created_at)->format('d/m/Y') }}</td>
                            <td class="text-center">
                                @if($permit->type == 'pulang_cepat')
                                <span class="badge bg-danger">Pulang Cepat</span>
                                @elseif($permit->type == 'keluar_sebentar')
                                <span class="badge bg-warning text-dark">Keluar Sebentar</span>
                                @else
                                <span class="badge bg-secondary">{{ $permit->type }}</span>
                                @endif
                            </td>
                            <td class="text-center text-danger fw-bold">{{ $permit->leave_time ?? '-' }}</td>
                            <td class="text-center text-success fw-bold">{{ $permit->return_time ?? 'Belum Kembali' }}</td>
                            <td>{{ $permit->reason ?? '-' }}</td>
                            <td><small>{{ $permit->handler?->name ?? 'Administrator IT' }}</small></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted bg-light">
                                <i class="bi bi-info-circle text-info fs-1 d-block empty-state-icon"></i>
                                Belum ada riwayat izin keluar/pulang untuk siswa ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection