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
    .activity-row:hover {
        background-color: #f8f9fa;
    }
</style>

<div class="container-fluid pt-3 mb-5">
    
    <!-- HEADER (RESPONSIF) -->
    <div class="row align-items-center mb-4">
        <div class="col-12">
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-clock-history text-primary me-2"></i> Riwayat Aktivitas Sistem</h4>
            <p class="text-muted mb-0 small">Pantau jejak rekam, perubahan data, dan aktivitas pengguna di dalam sistem untuk keperluan audit.</p>
        </div>
    </div>

    <!-- KARTU TABEL DATA -->
    <div class="card modern-card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold"><i class="bi bi-shield-check text-success me-2"></i> Log Sistem Keamanan</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-secondary" width="15%">Waktu & Tanggal</th>
                            <th class="text-secondary" width="20%">Pengguna</th>
                            <th class="text-secondary" width="20%">Modul / Aksi</th>
                            <th class="text-secondary">Deskripsi Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs ?? $activity_logs as $log)
                        <tr class="border-bottom border-light activity-row">
                            <td class="ps-4 py-3">
                                <span class="fw-bold text-dark"><i class="bi bi-calendar-event me-1 text-muted"></i> {{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y') }}</span><br>
                                <span class="text-secondary fw-medium small ms-4"><i class="bi bi-clock me-1"></i> {{ \Carbon\Carbon::parse($log->created_at)->format('H:i:s') }} WIB</span>
                            </td>
                            <td>
                                <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm">
                                    <i class="bi bi-person-badge-fill me-1"></i> {{ $log->user?->name ?? 'Sistem / Terhapus' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-info text-dark px-3 py-2 rounded-pill shadow-sm">
                                    <i class="bi bi-activity me-1"></i> {{ $log->action ?? 'Aktivitas' }}
                                </span>
                            </td>
                            <td class="text-wrap" style="max-width: 400px; line-height: 1.5;">
                                <span class="text-secondary">{{ $log->description }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-1 d-block mb-3 opacity-50"></i>
                                <em>Belum ada riwayat aktivitas yang tercatat di sistem.</em>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <!-- PAGINATION -->
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                @if(isset($logs) && $logs instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    {{ $logs->links() }}
                @elseif(isset($activity_logs) && $activity_logs instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    {{ $activity_logs->links() }}
                @endif
            </div>
            
        </div>
    </div>
</div>
@endsection