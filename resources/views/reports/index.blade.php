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
    .btn-action {
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 10px rgba(0,0,0,0.1);
    }
</style>

<div class="container-fluid pt-3 mb-5">

    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-file-earmark-bar-graph-fill text-primary me-2"></i> Rekapitulasi Laporan Kedisiplinan</h4>
        <p class="text-muted mb-0 small">Filter, lihat, dan cetak data kedisiplinan siswa aktif pada tahun ajaran berjalan.</p>
    </div>

    <!-- KOTAK FILTER & CETAK TERPADU -->
    <div class="card modern-card shadow-sm mb-4">
        <div class="card-header">
            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-funnel-fill me-2"></i> Filter Pencarian Data</h6>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('reports.index') }}" method="GET">
                <div class="row g-3">

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-secondary">Periode Tahun Ajaran</label>
                        <select name="period" class="form-select bg-light">
                            <option value="aktif" {{ ($period ?? 'aktif') === 'aktif' ? 'selected' : '' }}>
                                Aktif ({{ $currentAcademicYear ?? '2026/2027' }})
                            </option>
                            @foreach($archivedYears ?? [] as $yr)
                                <option value="{{ $yr }}" {{ ($period ?? '') === $yr ? 'selected' : '' }}>
                                    Arsip {{ $yr }}
                                </option>
                            @endforeach
                            <option value="arsip" {{ ($period ?? '') === 'arsip' ? 'selected' : '' }}>Semua Arsip Lama</option>
                            <option value="semua" {{ ($period ?? '') === 'semua' ? 'selected' : '' }}>Semua Tahun Ajaran</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-secondary">Mulai Tanggal</label>
                        <input type="date" name="start_date" class="form-control bg-light" value="{{ $startDate }}" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-secondary">Sampai Tanggal</label>
                        <input type="date" name="end_date" class="form-control bg-light" value="{{ $endDate }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-secondary">Pilih Kelas</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-buildings"></i></span>
                            <select name="class_id" class="form-select bg-light border-start-0">
                                <option value="semua">-- Semua Kelas --</option>
                                @foreach($classes ?? [] as $kelas)
                                    <option value="{{ $kelas->id }}" {{ (string) request('class_id') === (string) $kelas->id ? 'selected' : '' }}>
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
                                <option value="keterlambatan" {{ request('type', 'keterlambatan') === 'keterlambatan' ? 'selected' : '' }}>Keterlambatan</option>
                                <option value="pelanggaran" {{ request('type') === 'pelanggaran' ? 'selected' : '' }}>Pelanggaran</option>
                                <option value="absen" {{ request('type') === 'absen' ? 'selected' : '' }}>Tidak Hadir (Absensi)</option>
                            </select>
                        </div>
                    </div>

                </div>

                <div class="mt-4 pt-3 border-top d-flex gap-2 justify-content-end flex-wrap">
                    <button type="submit" name="action" value="filter" class="btn btn-primary fw-bold px-4 btn-action shadow-sm flex-fill flex-md-grow-0">
                        <i class="bi bi-search me-1"></i> Tampilkan di Tabel
                    </button>
                    <button type="submit" name="action" value="pdf" class="btn btn-danger fw-bold px-4 btn-action shadow-sm flex-fill flex-md-grow-0" formtarget="_blank">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak Rekap PDF
                    </button>
                    <button type="submit" name="action" value="excel" class="btn btn-success fw-bold px-4 btn-action shadow-sm flex-fill flex-md-grow-0">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Rekap (.xlsx)
                    </button>
                    <button type="submit" name="action" value="detail_excel" class="btn btn-outline-success fw-bold px-4 btn-action shadow-sm flex-fill flex-md-grow-0">
                        <i class="bi bi-table me-1"></i> Export Rincian (.xlsx)
                    </button>
                </div>
            </form>
        </div>
    </div>

    @php
        $reportType = request('type', 'keterlambatan');
    @endphp

    <div class="card modern-card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0 fw-bold text-dark">
                @if($reportType === 'keterlambatan')
                    <i class="bi bi-clock-history text-warning me-2"></i> Rincian Data Keterlambatan
                @elseif($reportType === 'pelanggaran')
                    <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i> Rincian Data Pelanggaran
                @else
                    <i class="bi bi-calendar-x-fill text-primary me-2"></i> Rincian Data Ketidakhadiran
                @endif
            </h6>
            <span class="badge bg-light text-primary border">{{ $periodLabel ?? 'Tahun Berjalan' }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tanggal</th>
                            <th class="text-secondary">Nama Siswa</th>
                            <th class="text-secondary">Kelas</th>

                            @if($reportType === 'keterlambatan')
                                <th class="text-secondary">Jam Datang</th>
                                <th class="text-secondary">Alasan</th>
                            @elseif($reportType === 'pelanggaran')
                                <th class="text-secondary">Bentuk Pelanggaran & Tindakan</th>
                            @elseif($reportType === 'absen')
                                <th class="text-secondary">Status</th>
                                <th class="text-secondary">Keterangan</th>
                            @endif

                            <th class="text-secondary">Dicatat Oleh</th>

                            @if($reportType === 'keterlambatan')
                                <th class="text-center text-secondary">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>

                        @if($reportType === 'keterlambatan')
                            @forelse($latenesses ?? [] as $l)
                            <tr class="border-bottom border-light">
                                <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($l->date)->format('d-m-Y') }}</td>
                                <td class="fw-bold text-dark">{{ $l->student?->name ?? '-' }}</td>
                                <td><span class="badge bg-secondary px-3 rounded-pill">{{ $l->student?->classRoom?->name ?? '-' }}</span></td>
                                <td><span class="text-danger fw-bold"><i class="bi bi-box-arrow-in-right me-1"></i> {{ \Carbon\Carbon::parse($l->time_in)->format('H:i') }} WIB</span></td>
                                <td class="text-muted">{{ $l->reason }}</td>
                                <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $l->handler?->name ?? '-' }}</small></td>
                                <td class="text-center py-2">
                                    <a href="{{ route('latenesses.print', $l->id) }}" class="btn btn-sm btn-outline-success btn-action fw-bold px-3" target="_blank">
                                        <i class="bi bi-printer-fill me-1"></i> Surat
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-clock-history fs-1 d-block mb-3 opacity-50"></i>
                                    Tidak ada data keterlambatan yang ditemukan pada periode ini.
                                </td>
                            </tr>
                            @endforelse

                        @elseif($reportType === 'pelanggaran')
                            @forelse($violations ?? [] as $v)
                            <tr class="border-bottom border-light">
                                <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($v->date)->format('d-m-Y') }}</td>
                                <td class="fw-bold text-dark">{{ $v->student?->name ?? '-' }}</td>
                                <td><span class="badge bg-secondary px-3 rounded-pill">{{ $v->student?->classRoom?->name ?? '-' }}</span></td>
                                <td class="text-wrap" style="max-width: 350px;"><span class="text-danger fw-medium">{{ $v->violation_type }}</span></td>
                                <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $v->handler?->name ?? '-' }}</small></td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-shield-check fs-1 d-block mb-3 opacity-50"></i>
                                    Tidak ada data pelanggaran yang ditemukan pada periode ini.
                                </td>
                            </tr>
                            @endforelse

                        @else
                            @forelse($absences ?? [] as $a)
                            <tr class="border-bottom border-light">
                                <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($a->date)->format('d-m-Y') }}</td>
                                <td class="fw-bold text-dark">{{ $a->student?->name ?? '-' }}</td>
                                <td><span class="badge bg-secondary px-3 rounded-pill">{{ $a->student?->classRoom?->name ?? '-' }}</span></td>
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
                                <td><small class="text-secondary fw-medium"><i class="bi bi-person-badge me-1"></i> {{ $a->handler?->name ?? '-' }}</small></td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-check fs-1 d-block mb-3 opacity-50"></i>
                                    Semua siswa hadir pada periode ini (tidak ada data absen).
                                </td>
                            </tr>
                            @endforelse
                        @endif

                    </tbody>
                </table>
            </div>

            @php
                $activeCollection = $reportType === 'keterlambatan' ? $latenesses : ($reportType === 'pelanggaran' ? $violations : $absences);
            @endphp
            @if($activeCollection instanceof \Illuminate\Pagination\LengthAwarePaginator && $activeCollection->hasPages())
                <div class="d-flex justify-content-center border-top pt-4 pb-3">
                    {{ $activeCollection->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
