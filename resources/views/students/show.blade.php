@extends('layouts.app')

@section('content')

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

@php
    $currentScope = $historyScope ?? ($student->is_alumni ? 'semua' : 'aktif');
    $waProfileMsg = "Yth. Bapak/Ibu Orang Tua/Wali dari *{$student->name}* (NIS: {$student->nis}, Kelas *" . ($student->classRoom?->name ?? '-') . "*), kami dari *" . ($globalAppName ?? 'SI PIKET SMK') . "* ingin menyampaikan informasi terkait kehadiran dan kedisiplinan putra/putri Bapak/Ibu.";
    $waProfileUrl = $student->whatsappParentUrl($waProfileMsg);
    $pointsVal = (int) ($totalViolationPoints ?? 0);
    $sanctionInfo = $sanctionStatus ?? \App\Models\Setting::evaluateSanction($pointsVal, $globalSetting ?? null);
@endphp

<div class="container-fluid pt-2">

    <!-- HEADER & TOMBOL AKSI -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h4 class="fw-bold text-dark m-0"><i class="bi bi-person-lines-fill text-primary me-2"></i> Profil Kedisiplinan Siswa</h4>
            <small class="text-muted">
                Menampilkan:
                <strong>{{ $currentScope === 'semua' ? 'Seluruh Riwayat Lintas Tahun Ajaran (Termasuk Arsip)' : 'Tahun Ajaran Berjalan (' . (\App\Models\Setting::currentAcademicYear()) . ')' }}</strong>
            </small>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <div class="btn-group shadow-sm" role="group" aria-label="Periode Riwayat">
                <a href="{{ route('students.show', ['student' => $student->id, 'scope' => 'aktif']) }}" class="btn btn-sm fw-bold {{ $currentScope === 'aktif' ? 'btn-primary' : 'btn-outline-primary bg-white' }}">
                    Tahun Berjalan
                </a>
                <a href="{{ route('students.show', ['student' => $student->id, 'scope' => 'semua']) }}" class="btn btn-sm fw-bold {{ $currentScope === 'semua' ? 'btn-primary' : 'btn-outline-primary bg-white' }}">
                    Semua Riwayat (Arsip)
                </a>
            </div>

            @if($waProfileUrl)
                <a href="{{ $waProfileUrl }}" target="_blank" rel="noopener" class="btn btn-outline-success fw-bold shadow-sm bg-white">
                    <i class="bi bi-whatsapp me-1"></i> WA Orang Tua
                </a>
            @endif

            @if(in_array(auth()->user()->role, ['admin', 'piket']) && !$student->is_alumni)
                <a href="{{ route('students.cards', ['student_id' => $student->id]) }}" target="_blank" class="btn btn-dark fw-bold shadow-sm">
                    <i class="bi bi-qr-code me-1"></i> Kartu QR
                </a>
            @endif

            <a href="{{ route('students.export_pdf', ['id' => $student->id, 'scope' => $currentScope]) }}" target="_blank" class="btn btn-success fw-bold shadow-sm">
                <i class="bi bi-printer-fill me-1"></i> Cetak Laporan PDF
            </a>
            <a href="{{ route('students.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm bg-white">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <!-- KARTU PROFIL UTAMA -->
    <div class="card modern-card mb-4 shadow-sm">
        <div class="card-body p-4 d-flex align-items-center justify-content-between gap-4 flex-wrap">
            <div class="d-flex align-items-center gap-4 flex-wrap">
                <div class="bg-light rounded-circle d-flex justify-content-center align-items-center shadow-sm text-secondary" style="width: 90px; height: 90px; font-size: 3.5rem;">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h4 class="fw-bold mb-0">{{ $student->name }}</h4>
                        @if($student->is_alumni)
                            <span class="badge bg-secondary rounded-pill px-3">Alumni</span>
                        @else
                            <span class="badge bg-success rounded-pill px-3">Siswa Aktif</span>
                        @endif
                        @if($showViolationPoints ?? false)
                            <span class="badge {{ $sanctionInfo['badge'] }} rounded-pill px-3">
                                {{ $sanctionInfo['label'] }}
                            </span>
                        @endif
                    </div>
                    <p class="text-muted mb-2">
                        NIS: <strong>{{ $student->nis }}</strong> |
                        Jenis Kelamin: {{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} |
                        WA Ortu: <strong>{{ $student->parent_phone ?: 'Belum diisi' }}</strong>
                    </p>
                    <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm fs-6">
                        <i class="bi bi-building me-1"></i> {{ $student->classRoom?->name ?? 'Belum ada kelas' }}
                    </span>
                </div>
            </div>

            @if(auth()->user()->role === 'admin')
                <a href="{{ route('students.edit', $student->id) }}" class="btn btn-sm btn-outline-warning text-dark fw-bold rounded-pill px-3">
                    <i class="bi bi-pencil-square me-1"></i> Edit Biodata / WA Ortu
                </a>
            @endif
        </div>
    </div>

    <!-- KARTU STATISTIK -->
    <div class="row g-3 mb-4">
        <div class="{{ ($showViolationPoints ?? false) ? 'col-md-3' : 'col-md-4' }}">
            <div class="card widget-card shadow-sm h-100 bg-warning">
                <div class="card-body p-4 text-dark">
                    <h6 class="fw-bold mb-1" style="opacity: 0.7;">Total Terlambat</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $student->latenesses_count }} <small class="fs-5">Kali</small></h2>
                    <i class="bi bi-hourglass-split widget-icon text-dark"></i>
                </div>
            </div>
        </div>
        <div class="{{ ($showViolationPoints ?? false) ? 'col-md-3' : 'col-md-4' }}">
            <div class="card widget-card shadow-sm h-100 bg-danger">
                <div class="card-body p-4 text-white">
                    <h6 class="fw-bold mb-1" style="color: #fca5a5;">Total Pelanggaran</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $student->violations_count }} <small class="fs-5">Kali</small></h2>
                    <i class="bi bi-exclamation-octagon-fill widget-icon text-white"></i>
                </div>
            </div>
        </div>
        @if($showViolationPoints ?? false)
        <div class="col-md-3">
            <div class="card widget-card shadow-sm h-100" style="background-color: #0f172a;">
                <div class="card-body p-4 text-white">
                    <h6 class="fw-bold mb-1 text-info">Akumulasi Poin</h6>
                    <h2 class="fw-bold mb-1 display-6">{{ $pointsVal }} <small class="fs-5">Poin</small></h2>
                    <span class="badge {{ $sanctionInfo['badge'] }} rounded-pill">{{ $sanctionInfo['label'] }}</span>
                    <i class="bi bi-award-fill widget-icon text-white"></i>
                </div>
            </div>
        </div>
        @endif
        <div class="{{ ($showViolationPoints ?? false) ? 'col-md-3' : 'col-md-4' }}">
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
                                    <th>Jam Datang</th>
                                    <th>Alasan</th>
                                    <th>Petugas</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($student->latenesses as $l)
                                <tr>
                                    <td class="ps-4">
                                        {{ \Carbon\Carbon::parse($l->date)->format('d/m/Y') }}
                                        @if($currentScope === 'semua' && $l->academic_year)
                                            <span class="badge bg-light text-secondary border ms-1">{{ $l->academic_year }}</span>
                                        @endif
                                    </td>
                                    <td><span class="badge bg-warning text-dark">{{ \Carbon\Carbon::parse($l->time_in)->format('H:i') }} WIB</span></td>
                                    <td class="text-wrap" style="max-width: 200px;"><small>{{ $l->reason }}</small></td>
                                    <td><small>{{ $l->handler?->name ?? '-' }}</small></td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted bg-light">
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
                    <h6 class="mb-0 fw-bold text-secondary"><i class="bi bi-calendar-check-fill me-2"></i> Riwayat Ketidakhadiran</h6>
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
                                    <td class="ps-4">
                                        {{ \Carbon\Carbon::parse($a->date)->format('d/m/Y') }}
                                        @if($currentScope === 'semua' && $a->academic_year)
                                            <span class="badge bg-light text-secondary border ms-1">{{ $a->academic_year }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ strcasecmp($a->status, 'Sakit') === 0 ? 'bg-warning text-dark' : (strcasecmp($a->status, 'Izin') === 0 ? 'bg-primary' : 'bg-danger') }}">
                                            {{ ucfirst(strtolower($a->status)) }}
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
                            <th class="ps-4" width="18%">Tanggal</th>
                            <th>Bentuk Pelanggaran & Tindakan</th>
                            @if($showViolationPoints ?? false)
                                <th class="text-center" width="12%">Poin</th>
                            @endif
                            <th width="20%">Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($student->violations as $v)
                        <tr>
                            <td class="ps-4">
                                {{ \Carbon\Carbon::parse($v->date)->format('d/m/Y') }}
                                @if($currentScope === 'semua' && $v->academic_year)
                                    <span class="badge bg-light text-secondary border ms-1">{{ $v->academic_year }}</span>
                                @endif
                            </td>
                            <td class="text-danger fw-bold text-wrap">{{ $v->violation_type }}</td>
                            @if($showViolationPoints ?? false)
                                <td class="text-center"><span class="badge bg-danger rounded-pill px-3">+{{ (int) $v->points }}</span></td>
                            @endif
                            <td><small>{{ $v->handler?->name ?? '-' }}</small></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ ($showViolationPoints ?? false) ? 4 : 3 }}" class="text-center py-5 text-muted bg-light">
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
                            <td class="ps-4">
                                {{ \Carbon\Carbon::parse($permit->created_at)->format('d/m/Y') }}
                                @if($currentScope === 'semua' && $permit->academic_year)
                                    <span class="badge bg-light text-secondary border ms-1">{{ $permit->academic_year }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($permit->type === 'pulang_cepat')
                                    <span class="badge bg-danger">Pulang Cepat</span>
                                @elseif($permit->type === 'keluar_sebentar')
                                    <span class="badge bg-warning text-dark">Keluar Sebentar</span>
                                @else
                                    <span class="badge bg-secondary">{{ $permit->type }}</span>
                                @endif
                            </td>
                            <td class="text-center text-danger fw-bold">{{ $permit->leave_time ? \Carbon\Carbon::parse($permit->leave_time)->format('H:i') : '-' }}</td>
                            <td class="text-center">
                                @if($permit->type === 'pulang_cepat')
                                    <span class="text-muted">- (Pulang)</span>
                                @elseif($permit->return_time)
                                    <span class="text-success fw-bold">{{ \Carbon\Carbon::parse($permit->return_time)->format('H:i') }}</span>
                                @else
                                    <span class="badge bg-warning text-dark">Belum Kembali</span>
                                @endif
                            </td>
                            <td>{{ $permit->reason ?? '-' }}</td>
                            <td><small>{{ $permit->handler?->name ?? '-' }}</small></td>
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
