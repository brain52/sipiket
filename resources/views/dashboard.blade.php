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
    }
    .modern-card .card-header {
        background-color: #ffffff;
        border-bottom: 2px solid #f1f5f9;
        padding: 1.25rem 1.5rem 1rem 1.5rem;
        border-radius: 15px 15px 0 0;
    }
    .modern-list-item {
        border-color: #f1f5f9;
        padding: 1rem 1.5rem;
        transition: background-color 0.2s;
    }
    .modern-list-item:hover {
        background-color: #f8fafc;
    }
    .badge-modern {
        font-size: 0.85rem;
        padding: 0.4em 0.8em;
    }
</style>

<div class="container-fluid pt-2">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark mb-0">
            Ringkasan Hari Ini
            <span class="text-muted fs-6 ms-2 fw-normal">({{ \Carbon\Carbon::now()->translatedFormat('d F Y') }})</span>
        </h4>
    </div>

    <!-- ================= PENGINGAT ABSEN IN-APP ================= -->
    @php
        $currentTime = \Carbon\Carbon::now();
    @endphp

    @if(in_array(auth()->user()->role, ['guru', 'piket']))
        @if(!$myAttendance)
            <div class="alert alert-danger shadow-sm border-0 d-flex align-items-center mb-4" style="border-radius: 10px;">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-danger me-3"></i>
                <div>
                    <h6 class="fw-bold mb-1">Peringatan Sistem!</h6>
                    <span class="small">Anda belum melakukan Absen Masuk hari ini. <a href="{{ route('teacher_attendances.create') }}" class="alert-link text-decoration-underline">Klik di sini untuk absen sekarang.</a></span>
                </div>
            </div>
        @elseif($myAttendance && !$myAttendance->clock_out && $currentTime->format('H:i') >= '14:00')
            <div class="alert alert-warning shadow-sm border-0 d-flex align-items-center mb-4" style="border-radius: 10px;">
                <i class="bi bi-bell-fill fs-3 text-warning me-3"></i>
                <div>
                    <h6 class="fw-bold mb-1">Pengingat Pulang!</h6>
                    <span class="small">Jam kerja akan segera usai. Jangan lupa untuk melakukan Absen Pulang sebelum meninggalkan sekolah. <a href="{{ route('teacher_attendances.create') }}" class="alert-link text-decoration-underline">Klik di sini untuk absen pulang.</a></span>
                </div>
            </div>
        @endif
    @endif

    <!-- ================= 1. STATISTIK SISWA ================= -->
    <h6 class="fw-bold text-secondary mb-3 mt-2" style="letter-spacing: 0.5px;"><i class="bi bi-mortarboard-fill me-2"></i> STATISTIK SISWA AKTIF</h6>
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card widget-card shadow-sm h-100" style="background: linear-gradient(135deg, #2563eb, #3b82f6);">
                <div class="card-body p-4 text-white">
                    <h6 class="fw-bold mb-1" style="color: #bfdbfe;">Total Siswa Aktif</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $stats['total_students'] }}</h2>
                    <i class="bi bi-people-fill widget-icon text-white"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card widget-card shadow-sm h-100 bg-warning">
                <div class="card-body p-4 text-dark">
                    <h6 class="fw-bold mb-1" style="opacity: 0.7;">Siswa Terlambat Hari Ini</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $stats['lateness_today'] }}</h2>
                    <i class="bi bi-hourglass-split widget-icon text-dark"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card widget-card shadow-sm h-100 bg-danger">
                <div class="card-body p-4 text-white">
                    <h6 class="fw-bold mb-1" style="color: #fca5a5;">Pelanggaran Hari Ini</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $stats['violation_today'] }}</h2>
                    <i class="bi bi-exclamation-octagon-fill widget-icon text-white"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card widget-card shadow-sm h-100" style="background-color: #64748b;">
                <div class="card-body p-4 text-white">
                    <h6 class="fw-bold mb-1" style="color: #cbd5e1;">Tidak Hadir Hari Ini</h6>
                    <h2 class="fw-bold mb-0 display-6">{{ $stats['absence_today'] }}</h2>
                    <i class="bi bi-person-dash-fill widget-icon text-white"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= 2. STATISTIK ADMINISTRASI & GURU ================= -->
    <h6 class="fw-bold text-secondary mb-3 mt-4" style="letter-spacing: 0.5px;"><i class="bi bi-person-workspace me-2"></i> ADMINISTRASI & GURU</h6>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card widget-card shadow-sm h-100" style="background-color: #e0f2fe;">
                <div class="card-body p-4 text-dark">
                    <h6 class="fw-bold text-secondary mb-1">Surat Izin Keluar/Pulang</h6>
                    <div class="d-flex align-items-baseline gap-2">
                        <h2 class="fw-bold mb-0 text-info display-6">{{ $siswaIzin }}</h2>
                        <span class="fw-bold text-secondary">Surat</span>
                    </div>
                    <i class="bi bi-envelope-open-fill widget-icon text-info"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card widget-card shadow-sm h-100" style="background-color: #dcfce7;">
                <div class="card-body p-4 text-dark">
                    <h6 class="fw-bold text-secondary mb-1">Guru Hadir (Absen)</h6>
                    <div class="d-flex align-items-baseline gap-2">
                        <h2 class="fw-bold mb-0 text-success display-6">{{ $guruHadir }}</h2>
                        <span class="fw-bold text-secondary">Guru</span>
                    </div>
                    <i class="bi bi-check-circle-fill widget-icon text-success"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card widget-card shadow-sm h-100" style="background-color: #f1f5f9;">
                <div class="card-body p-4 text-dark">
                    <h6 class="fw-bold text-secondary mb-1">Guru Terlambat</h6>
                    <div class="d-flex align-items-baseline gap-2">
                        <h2 class="fw-bold mb-0 text-secondary display-6">{{ $guruTelat }}</h2>
                        <span class="fw-bold text-secondary">Guru</span>
                    </div>
                    <i class="bi bi-clock-fill widget-icon text-secondary"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= 3. GRAFIK KEDISIPLINAN ================= -->
    <div class="row mb-5 mt-4">
        <div class="col-12">
            <div class="card modern-card shadow-sm border-0">
                <div class="card-header bg-white">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-bar-chart-line-fill text-primary me-2"></i> Statistik Kedisiplinan (7 Hari Terakhir)</h6>
                </div>
                <div class="card-body p-4">
                    <div style="position: relative; height: 350px; width: 100%;">
                        <canvas id="disiplinChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= 4. DAFTAR TOP 5 ================= -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card modern-card h-100 shadow-sm border-0 d-flex flex-column">
                <div class="card-header">
                    <h6 class="fw-bold text-warning mb-0"><i class="bi bi-hourglass-bottom me-2 text-dark"></i> Top 5 Terlambat</h6>
                </div>
                <ul class="list-group list-group-flush rounded-bottom">
                    @forelse($topLatenesses as $student)
                        <li class="list-group-item modern-list-item d-flex justify-content-between align-items-center border-bottom border-light">
                            <div>
                                <a href="{{ route('students.show', $student->id) }}" class="fw-bold text-dark text-decoration-none d-block">{{ $student->name }}</a>
                                <small class="text-muted">{{ $student->classRoom?->name ?? '-' }}</small>
                            </div>
                            <span class="badge bg-warning text-dark rounded-pill badge-modern shadow-sm">{{ $student->latenesses_count }}x</span>
                        </li>
                    @empty
                        <li class="list-group-item modern-list-item text-center text-muted py-4">Belum ada data</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-md-4 mt-3 mt-md-0">
            <div class="card modern-card h-100 shadow-sm border-0 d-flex flex-column">
                <div class="card-header">
                    <h6 class="fw-bold text-danger mb-0"><i class="bi bi-exclamation-triangle-fill me-2"></i> Top 5 Pelanggaran</h6>
                </div>
                <ul class="list-group list-group-flush rounded-bottom">
                    @forelse($topViolations as $student)
                        <li class="list-group-item modern-list-item d-flex justify-content-between align-items-center border-bottom border-light">
                            <div>
                                <a href="{{ route('students.show', $student->id) }}" class="fw-bold text-dark text-decoration-none d-block">{{ $student->name }}</a>
                                <small class="text-muted">{{ $student->classRoom?->name ?? '-' }}</small>
                            </div>
                            <span class="badge bg-danger rounded-pill badge-modern shadow-sm">{{ $student->violations_count }}x</span>
                        </li>
                    @empty
                        <li class="list-group-item modern-list-item text-center text-muted py-4">Belum ada data</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-md-4 mt-3 mt-md-0">
            <div class="card modern-card h-100 shadow-sm border-0 d-flex flex-column">
                <div class="card-header">
                    <h6 class="fw-bold text-secondary mb-0"><i class="bi bi-person-dash-fill me-2"></i> Top 5 Tidak Masuk</h6>
                </div>
                <ul class="list-group list-group-flush rounded-bottom">
                    @forelse($topAbsences as $student)
                        <li class="list-group-item modern-list-item d-flex justify-content-between align-items-center border-bottom border-light">
                            <div>
                                <a href="{{ route('students.show', $student->id) }}" class="fw-bold text-dark text-decoration-none d-block">{{ $student->name }}</a>
                                <small class="text-muted">{{ $student->classRoom?->name ?? '-' }}</small>
                            </div>
                            <span class="badge bg-secondary rounded-pill badge-modern shadow-sm">{{ $student->absences_count }}x</span>
                        </li>
                    @empty
                        <li class="list-group-item modern-list-item text-center text-muted py-4">Belum ada data</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <!-- ================= 5. RIWAYAT TERBARU ================= -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-radius: 15px 15px 0 0;">
            <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-clock-history text-warning me-2"></i> 5 Riwayat Keterlambatan Terbaru</h6>
            @if(in_array(auth()->user()->role, ['admin', 'piket']))
                <a href="{{ route('latenesses.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">Lihat Semua</a>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Jam Datang</th>
                            <th>Alasan</th>
                            <th>Dicatat Oleh</th>
                            @if(in_array(auth()->user()->role, ['admin', 'piket']))
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($recent_latenesses as $item)
                        <tr>
                            <td class="ps-4 text-secondary">{{ \Carbon\Carbon::parse($item->date)->format('d/m/Y') }}</td>
                            <td class="fw-bold">{{ $item->student?->name ?? '-' }}</td>
                            <td><span class="badge bg-secondary">{{ $item->student?->classRoom?->name ?? '-' }}</span></td>
                            <td><span class="text-danger fw-bold">{{ \Carbon\Carbon::parse($item->time_in)->format('H:i') }} WIB</span></td>
                            <td>{{ $item->reason }}</td>
                            <td>{{ $item->handler?->name ?? '-' }}</td>
                            @if(in_array(auth()->user()->role, ['admin', 'piket']))
                                <td>
                                    <a href="{{ route('latenesses.print', $item->id) }}" class="btn btn-sm btn-success fw-bold shadow-sm" target="_blank">
                                        <i class="bi bi-printer-fill me-1"></i> Cetak Surat
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ in_array(auth()->user()->role, ['admin', 'piket']) ? 7 : 6 }}" class="text-center py-4 text-muted">Belum ada catatan keterlambatan pada tahun ajaran ini.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-5" style="border-radius: 15px;">
        <div class="card-header py-3 d-flex justify-content-between align-items-center" style="background-color: #fff1f2; border-radius: 15px 15px 0 0;">
            <h6 class="mb-0 fw-bold text-danger"><i class="bi bi-shield-exclamation me-2"></i> 5 Riwayat Pelanggaran Terbaru</h6>
            <a href="{{ route('violations.index') }}" class="btn btn-sm btn-outline-danger fw-bold">Lihat Semua</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Bentuk Pelanggaran</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent_violations as $item)
                        <tr>
                            <td class="ps-4 text-secondary">{{ \Carbon\Carbon::parse($item->date)->format('d/m/Y') }}</td>
                            <td class="fw-bold">{{ $item->student?->name ?? '-' }}</td>
                            <td><span class="badge bg-secondary">{{ $item->student?->classRoom?->name ?? '-' }}</span></td>
                            <td class="text-danger fw-bold text-wrap" style="min-width: 280px; max-width: 420px;">{{ $item->violation_type }}</td>
                            <td>{{ $item->handler?->name ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada catatan pelanggaran pada tahun ajaran ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('disiplinChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($labels),
            datasets: [
                {
                    label: 'Siswa Terlambat',
                    data: @json($latenessData),
                    backgroundColor: 'rgba(255, 193, 7, 0.7)',
                    borderColor: '#ffc107',
                    borderWidth: 1,
                    borderRadius: 5
                },
                {
                    label: 'Siswa Melanggar',
                    data: @json($violationData),
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: '#dc3545',
                    borderWidth: 1,
                    borderRadius: 5
                },
                {
                    label: 'Tidak Hadir (Absen)',
                    data: @json($absenceData),
                    backgroundColor: 'rgba(108, 117, 125, 0.7)',
                    borderColor: '#6c757d',
                    borderWidth: 1,
                    borderRadius: 5
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: { boxWidth: 12, font: { size: 11 } }
                }
            }
        }
    });
</script>
@endsection
