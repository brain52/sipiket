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
</style>

<div class="container-fluid pt-3 mb-5">
    
    <!-- HEADER (RESPONSIF) -->
    <div class="row align-items-center mb-4">
        <div class="col-12">
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-calendar2-check-fill text-primary me-2"></i> Rekap Kehadiran Guru</h4>
            <p class="text-muted mb-0 small">Pantau log jam masuk, jam pulang, serta catatan keterlambatan tenaga pendidik.</p>
        </div>
    </div>

    <!-- KARTU TABEL DATA -->
    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Log Presensi Guru</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary">Tanggal</th>
                            <th class="text-secondary">Nama Guru</th>
                            <th class="text-secondary">Jam Masuk</th>
                            <th class="text-secondary">Jam Pulang</th>
                            <th class="text-secondary">Status</th>
                            <th class="text-secondary">Alasan Telat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attendances as $absen)
                        <tr class="border-bottom border-light">
                            <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($absen->date)->format('d-m-Y') }}</td>
                            <td class="fw-bold text-dark">{{ $absen->user?->name ?? 'User Terhapus' }}</td>
                            
                            <!-- Jam Masuk -->
                            <td>
                                @if($absen->clock_in)
                                    <span class="fw-bold text-primary"><i class="bi bi-box-arrow-in-right me-1"></i> {{ \Carbon\Carbon::parse($absen->clock_in)->format('H:i') }} WIB</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            <!-- Jam Pulang -->
                            <td>
                                @if($absen->clock_out)
                                    <span class="fw-bold text-success"><i class="bi bi-box-arrow-right me-1"></i> {{ \Carbon\Carbon::parse($absen->clock_out)->format('H:i') }} WIB</span>
                                @else
                                    <span class="text-muted fst-italic"><i class="bi bi-hourglass-split me-1"></i> Belum Pulang</span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td>
                                @if($absen->status == 'terlambat')
                                    <span class="badge bg-danger px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terlambat</span>
                                @else
                                    <span class="badge bg-success px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-check-circle-fill me-1"></i> Hadir / Tepat Waktu</span>
                                @endif
                            </td>
                            
                            <!-- Alasan Telat -->
                            <td>
                                @if($absen->status == 'terlambat')
                                    <span class="text-danger fw-medium small"><i class="bi bi-chat-left-text me-1"></i> {{ $absen->lateness_reason }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-1 d-block mb-3 opacity-50"></i>
                                Belum ada data kehadiran guru yang tercatat.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <!-- PAGINATION -->
            @if($attendances->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $attendances->links() }}
            </div>
            @endif
            
        </div>
    </div>
</div>
@endsection