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
    .btn-action {
        border-radius: 8px;
    }
</style>

@php
    $isAdmin = auth()->user()->role === 'admin';
@endphp

<div class="container-fluid pt-3 mb-5">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-calendar2-check-fill text-primary me-2"></i> {{ $isAdmin ? 'Rekap Presensi Kehadiran Guru & Staf' : 'Riwayat Kehadiran Saya' }}</h4>
            <p class="text-muted mb-0 small">Pantau log jam masuk, jam pulang, keterlambatan, serta catatan izin/sakit tenaga pendidik.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if($isAdmin)
                <button type="button" class="btn btn-primary fw-bold shadow-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#manualAttendanceModal" style="border-radius: 10px;">
                    <i class="bi bi-person-plus-fill me-1"></i> Catat Izin / Sakit Guru
                </button>
                <a href="{{ route('teacher_attendances.export_pdf', request()->query()) }}" target="_blank" class="btn btn-danger fw-bold shadow-sm px-3 py-2" style="border-radius: 10px;">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak PDF
                </a>
                <a href="{{ route('teacher_attendances.export_excel', request()->query()) }}" class="btn btn-success fw-bold shadow-sm px-3 py-2" style="border-radius: 10px;">
                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Export (.xlsx)
                </a>
            @else
                <a href="{{ route('teacher_attendances.create') }}" class="btn btn-primary fw-bold shadow-sm px-3 py-2" style="border-radius: 10px;">
                    <i class="bi bi-fingerprint me-1"></i> Buka Halaman Absen GPS
                </a>
            @endif
        </div>
    </div>

    <!-- RINGKASAN STATISTIK -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card modern-card shadow-sm p-3 border-start border-4 border-success">
                <div class="text-muted small fw-bold">Hadir Tepat Waktu</div>
                <div class="fs-4 fw-bold text-success">{{ $summary['hadir'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card modern-card shadow-sm p-3 border-start border-4 border-danger">
                <div class="text-muted small fw-bold">Terlambat</div>
                <div class="fs-4 fw-bold text-danger">{{ $summary['terlambat'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card modern-card shadow-sm p-3 border-start border-4 border-primary">
                <div class="text-muted small fw-bold">Izin / Dinas</div>
                <div class="fs-4 fw-bold text-primary">{{ $summary['izin'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card modern-card shadow-sm p-3 border-start border-4 border-warning">
                <div class="text-muted small fw-bold">Sakit</div>
                <div class="fs-4 fw-bold text-warning">{{ $summary['sakit'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    <!-- FILTER PENCARIAN -->
    <div class="card modern-card shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('teacher_attendances.index') }}" method="GET" class="row g-2 align-items-end m-0">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control bg-light" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control bg-light" value="{{ request('end_date') }}">
                </div>
                @if($isAdmin)
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">Guru / Staf</label>
                    <select name="user_id" class="form-select bg-light">
                        <option value="">-- Semua Guru & Staf --</option>
                        @foreach($teachers ?? [] as $t)
                            <option value="{{ $t->id }}" {{ (string) request('user_id') === (string) $t->id ? 'selected' : '' }}>
                                {{ $t->name }} ({{ strtoupper($t->role) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="{{ $isAdmin ? 'col-md-3' : 'col-md-6' }} d-flex gap-2">
                    <div class="flex-grow-1">
                        <label class="form-label small fw-bold text-secondary mb-1">Status</label>
                        <select name="status" class="form-select bg-light">
                            <option value="">Semua Status</option>
                            <option value="hadir" {{ request('status') === 'hadir' ? 'selected' : '' }}>Hadir Tepat Waktu</option>
                            <option value="terlambat" {{ request('status') === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                            <option value="izin" {{ request('status') === 'izin' ? 'selected' : '' }}>Izin / Dinas</option>
                            <option value="sakit" {{ request('status') === 'sakit' ? 'selected' : '' }}>Sakit</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary fw-bold px-3"><i class="bi bi-funnel-fill"></i></button>
                    @if(request('start_date') || request('end_date') || request('user_id') || request('status'))
                        <a href="{{ route('teacher_attendances.index') }}" class="btn btn-outline-secondary fw-bold px-3" title="Reset Filter"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- KARTU TABEL DATA -->
    <div class="card modern-card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold"><i class="bi bi-table text-secondary me-2"></i> Log Presensi Guru</h6>
            <span class="badge bg-light text-secondary border">Total: {{ $attendances->total() }} Data</span>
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
                            <th class="text-secondary">Keterangan / Alasan</th>
                            @if($isAdmin)
                                <th class="text-center text-secondary">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attendances as $absen)
                        <tr class="border-bottom border-light">
                            <td class="ps-4 fw-medium text-secondary">{{ \Carbon\Carbon::parse($absen->date)->format('d-m-Y') }}</td>
                            <td class="fw-bold text-dark">{{ $absen->user?->name ?? 'User Terhapus' }}</td>

                            <td>
                                @if($absen->clock_in)
                                    <span class="fw-bold text-primary"><i class="bi bi-box-arrow-in-right me-1"></i> {{ \Carbon\Carbon::parse($absen->clock_in)->format('H:i') }} WIB</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            <td>
                                @if($absen->clock_out)
                                    <span class="fw-bold text-success"><i class="bi bi-box-arrow-right me-1"></i> {{ \Carbon\Carbon::parse($absen->clock_out)->format('H:i') }} WIB</span>
                                @elseif(in_array($absen->status, ['izin', 'sakit'], true))
                                    <span class="text-muted">-</span>
                                @else
                                    <span class="text-muted fst-italic"><i class="bi bi-hourglass-split me-1"></i> Belum Pulang</span>
                                @endif
                            </td>

                            <td>
                                @if($absen->status === 'terlambat')
                                    <span class="badge bg-danger px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terlambat</span>
                                @elseif($absen->status === 'izin')
                                    <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-envelope-paper-fill me-1"></i> Izin / Dinas</span>
                                @elseif($absen->status === 'sakit')
                                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-thermometer-half me-1"></i> Sakit</span>
                                @else
                                    <span class="badge bg-success px-3 py-2 rounded-pill shadow-sm"><i class="bi bi-check-circle-fill me-1"></i> Hadir / Tepat Waktu</span>
                                @endif
                            </td>

                            <td class="text-wrap" style="max-width: 260px;">
                                @if($absen->lateness_reason)
                                    <span class="{{ $absen->status === 'terlambat' ? 'text-danger' : 'text-secondary' }} fw-medium small">
                                        <i class="bi bi-chat-left-text me-1"></i> {{ $absen->lateness_reason }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            @if($isAdmin)
                            <td class="text-center py-2">
                                <form id="del-teacher-att-{{ $absen->id }}" action="{{ route('teacher_attendances.destroy', $absen->id) }}" method="POST" class="m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" onclick="hapusPresensiGuru({{ $absen->id }})" class="btn btn-sm btn-danger btn-action shadow-sm px-2" title="Hapus Data">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-1 d-block mb-3 opacity-50"></i>
                                Belum ada data kehadiran guru yang tercatat pada filter ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($attendances->hasPages())
            <div class="d-flex justify-content-center border-top pt-4 pb-3">
                {{ $attendances->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

@if($isAdmin)
<!-- MODAL CATAT IZIN / SAKIT GURU -->
<div class="modal fade" id="manualAttendanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none;">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill text-primary me-2"></i> Catat Izin / Sakit / Presensi Manual Guru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('teacher_attendances.store_manual') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Pilih Guru / Staf</label>
                        <select name="user_id" class="form-select bg-light" required>
                            <option value="">-- Pilih Nama Guru / Staf --</option>
                            @foreach($teachers ?? [] as $t)
                                <option value="{{ $t->id }}">{{ $t->name }} ({{ strtoupper($t->role) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">Tanggal</label>
                            <input type="date" name="date" class="form-control bg-light" value="{{ now()->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">Status Kehadiran</label>
                            <select name="status" id="manual_status" class="form-select bg-light" required>
                                <option value="izin">Izin / Dinas Luar</option>
                                <option value="sakit">Sakit</option>
                                <option value="hadir">Hadir Manual (Kendala HP/GPS)</option>
                                <option value="terlambat">Terlambat Manual</option>
                            </select>
                        </div>
                    </div>
                    <div class="row" id="manual_clock_group" style="display: none;">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">Jam Masuk (Opsional)</label>
                            <input type="time" name="clock_in" class="form-control bg-light">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">Jam Pulang (Opsional)</label>
                            <input type="time" name="clock_out" class="form-control bg-light">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small text-secondary">Keterangan / Alasan</label>
                        <textarea name="lateness_reason" class="form-control bg-light" rows="2" maxlength="255" placeholder="Contoh: Surat dokter / Tugas dinas MGMP..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pb-4 px-4">
                    <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Presensi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const statusSel = document.getElementById('manual_status');
        const clockGroup = document.getElementById('manual_clock_group');
        if (statusSel && clockGroup) {
            statusSel.addEventListener('change', function() {
                clockGroup.style.display = (this.value === 'hadir' || this.value === 'terlambat') ? 'flex' : 'none';
            });
        }
    });

    function hapusPresensiGuru(id) {
        Swal.fire({
            title: 'Hapus Catatan Presensi?',
            text: 'Data presensi guru pada tanggal tersebut akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('del-teacher-att-' + id).submit();
            }
        });
    }
</script>
@endif
@endsection
