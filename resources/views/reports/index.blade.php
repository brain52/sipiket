@extends('layouts.app')

@section('content')

<!-- === CSS KHUSUS ENTERPRISE UI === -->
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
    .btn-action {
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 10px rgba(0,0,0,0.1);
    }
    .form-control:focus, .form-select:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.1);
    }
</style>

<div class="container-fluid pt-3 mb-5">
    
    <!-- HEADER -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-file-earmark-bar-graph-fill text-primary me-2"></i> Rekapitulasi Laporan Kedisiplinan</h4>
        <p class="text-muted mb-0 small">Filter, lihat, dan cetak data kedisiplinan siswa dengan mudah dan cepat.</p>
    </div>

    <!-- KOTAK FILTER & CETAK TERPADU -->
    <div class="card modern-card shadow-sm mb-4">
        <div class="card-header">
            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-funnel-fill me-2"></i> Filter Pencarian Data</h6>
        </div>
        <div class="card-body p-4">
            <!-- Form diarahkan ke reports.index, pastikan controller menangkap request('action') -->
            <form action="{{ route('reports.index') }}" method="GET">
                <div class="row g-3">
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-secondary">Mulai Tanggal</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-calendar3"></i></span>
                            <input type="date" name="start_date" class="form-control bg-light border-start-0" value="{{ request('start_date', \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d')) }}" required>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-secondary">Sampai Tanggal</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-calendar3"></i></span>
                            <input type="date" name="end_date" class="form-control bg-light border-start-0" value="{{ request('end_date', \Carbon\Carbon::today()->format('Y-m-d')) }}" required>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-secondary">Pilih Kelas</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-buildings"></i></span>
                            <select name="class_id" class="form-select bg-light border-start-0">
                                <option value="semua">-- Semua Kelas --</option>
                                @foreach($classes ?? [] as $kelas)
                                    <option value="{{ $kelas->id }}" {{ request('class_id') == $kelas->id ? 'selected' : '' }}>
                                        {{ $kelas->name }} ({{ $kelas->major }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-secondary">Jenis Laporan</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-ui-checks-grid"></i></span>
                            <select name="type" class="form-select bg-light border-start-0">
                                <option value="keterlambatan" {{ request('type') == 'keterlambatan' ? 'selected' : '' }}>Keterlambatan</option>
                                <option value="pelanggaran" {{ request('type') == 'pelanggaran' ? 'selected' : '' }}>Pelanggaran</option>
                                <option value="absen" {{ request('type') == 'absen' ? 'selected' : '' }}>Tidak Hadir (Absensi)</option>
                            </select>
                        </div>
                    </div>

                </div>

                <!-- TOMBOL AKSI TERPUSAT -->
                <div class="mt-4 pt-3 border-top d-flex gap-2 justify-content-end flex-wrap">
                    <button type="submit" name="action" value="filter" class="btn btn-primary fw-bold px-4 btn-action shadow-sm flex-fill flex-md-grow-0">
                        <i class="bi bi-search me-1"></i> Tampilkan di Tabel
                    </button>
                    <!-- formtarget="_blank" agar PDF otomatis terbuka di tab baru -->
                    <button type="submit" name="action" value="pdf" class="btn btn-danger fw-bold px-4 btn-action shadow-sm flex-fill flex-md-grow-0" formtarget="_blank">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak PDF
                    </button>
                    <button type="submit" name="action" value="excel" class="btn btn-success fw-bold px-4 btn-action shadow-sm flex-fill flex-md-grow-0">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL HASIL PENCARIAN DINAMIS -->
    @php
        // Ambil tipe laporan saat ini (default: keterlambatan)
        $reportType = request('type', 'keterlambatan');
    @endphp

    <div class="card modern-card shadow-sm mb-4">
        <div class="card-header">
            <h6 class="mb-0 fw-bold text-dark">
                @if($reportType == 'keterlambatan')
                    <i class="bi bi-clock-history text-warning me-2"></i> Rincian Data Keterlambatan
                @elseif($reportType == 'pelanggaran')
                    <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i> Rincian Data Pelanggaran
                @else
                    <i class="bi bi-calendar-x-fill text-primary me-2"></i> Rincian Data Absensi
                @endif
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tanggal</th>
                            <th class="text-secondary">Nama Siswa</th>
                            <th class="text-secondary">Kelas</th>
                            
                            <!-- Header Dinamis Sesuai Jenis -->
                            @if($reportType == 'keterlambatan')
                                <th class="text-secondary">Jam Datang</th>
                                <th class="text-secondary">Alasan</th>
                            @elseif($reportType == 'pelanggaran')
                                <th class="text-secondary">Jenis Pelanggaran</th>
                                <th class="text-secondary">Poin</th>
                            @elseif($reportType == 'absen')
                                <th class="text-secondary">Status</th>
                                <th class="text-secondary">Keterangan</th>
                            @endif
                            
                            <th class="text-secondary">Dicatat Oleh</th>
                            
                            @if($reportType == 'keterlambatan')
                                <th class="text-center text-secondary">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        
                        {{-- 1. JIKA KETERLAMBATAN --}}
                        @if($reportType == 'keterlambatan')
                            @if(isset($latenesses) && $latenesses->count() > 0)
                                @foreach($latenesses as $l)
                                <tr class="border-bottom border-light">
                                    <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($l->date)->format('d-m-Y') }}</td>
                                    <td class="fw-bold text-dark">{{ $l->student->name }}</td>
                                    <td><span class="badge bg-secondary px-3 rounded-pill">{{ $l->student->classRoom?->name ?? '-' }}</span></td>
                                    <td><span class="text-danger fw-bold"><i class="bi bi-box-arrow-in-right me-1"></i> {{ \Carbon\Carbon::parse($l->created_at)->format('H:i:s') }}</span></td>
                                    <td class="text-muted">{{ $l->reason }}</td>
                                    <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $l->handler->name ?? '-' }}</small></td>
                                    <td class="text-center py-2">
                                        <a href="{{ route('latenesses.print', $l->id) }}" class="btn btn-sm btn-outline-success btn-action fw-bold px-3" target="_blank">
                                            <i class="bi bi-printer-fill me-1"></i> Struk
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-clock-history fs-1 d-block mb-3 opacity-50"></i>
                                        Tidak ada data keterlambatan yang ditemukan.
                                    </td>
                                </tr>
                            @endif
                        
                        {{-- 2. JIKA PELANGGARAN --}}
                        @elseif($reportType == 'pelanggaran')
                            @if(isset($violations) && $violations->count() > 0)
                                @foreach($violations as $v)
                                <tr class="border-bottom border-light">
                                    <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($v->date)->format('d-m-Y') }}</td>
                                    <td class="fw-bold text-dark">{{ $v->student->name }}</td>
                                    <td><span class="badge bg-secondary px-3 rounded-pill">{{ $v->student->classRoom?->name ?? '-' }}</span></td>
                                    <td class="text-wrap" style="max-width: 250px;"><span class="text-muted text-truncate d-block" title="{{ $v->violation_type }}">{{ $v->violation_type }}</span></td>
                                    <td><span class="badge bg-danger px-3 rounded-pill shadow-sm">+{{ $v->points }} Poin</span></td>
                                    <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $v->handler->name ?? '-' }}</small></td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-shield-check fs-1 d-block mb-3 opacity-50"></i>
                                        Luar biasa! Tidak ada data pelanggaran yang ditemukan.
                                    </td>
                                </tr>
                            @endif
                            
                        {{-- 3. JIKA ABSEN --}}
                        @elseif($reportType == 'absen')
                            @if(isset($absences) && $absences->count() > 0)
                                @foreach($absences as $a)
                                <tr class="border-bottom border-light">
                                    <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($a->date)->format('d-m-Y') }}</td>
                                    <td class="fw-bold text-dark">{{ $a->student->name }}</td>
                                    <td><span class="badge bg-secondary px-3 rounded-pill">{{ $a->student->classRoom?->name ?? '-' }}</span></td>
                                    <td>
                                        @if($a->status == 'Sakit')
                                            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-thermometer-half me-1"></i> Sakit</span>
                                        @elseif($a->status == 'Izin')
                                            <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-envelope-paper me-1"></i> Izin</span>
                                        @else
                                            <span class="badge bg-danger px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-x-circle me-1"></i> Alpa</span>
                                        @endif
                                    </td>
                                    <td class="text-muted">{{ $a->notes ?? '-' }}</td>
                                    <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $a->handler->name ?? '-' }}</small></td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-calendar-check fs-1 d-block mb-3 opacity-50"></i>
                                        Sempurna! Semua siswa hadir (Tidak ada data absen).
                                    </td>
                                </tr>
                            @endif
                        @endif

                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection