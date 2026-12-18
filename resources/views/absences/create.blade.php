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
        transition: all 0.2s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
    }
    .input-group .input-group-text {
        background-color: #f8f9fa;
        color: #6c757d;
        border-right: none;
    }
    .input-group .form-control,
    .input-group .form-select {
        border-left: none;
        background-color: #f8f9fa;
    }
    .input-group .form-control:focus,
    .input-group .form-select:focus {
        background-color: #ffffff;
        box-shadow: none;
        border-color: #dee2e6;
    }
    .input-group:focus-within .input-group-text,
    .input-group:focus-within .form-control,
    .input-group:focus-within .form-select {
        border-color: #0d6efd;
        background-color: #ffffff;
    }
    .input-group:focus-within .input-group-text {
        color: #0d6efd;
    }
    .btn-group .btn {
        padding: 0.4rem 1rem;
        font-weight: 700;
    }
    @media (max-width: 576px) {
        .btn-group .btn {
            padding: 0.3rem 0.6rem;
        }
    }
</style>

<div class="container-fluid pt-3 mb-5">

    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-calendar-check-fill text-primary me-2"></i> Input Absensi Harian</h4>
        <p class="text-muted mb-0 small">Catat atau perbarui kehadiran siswa secara cepat, akurat, dan tersinkronisasi.</p>
    </div>

    <!-- KARTU 1: FILTER KELAS & TANGGAL -->
    <div class="card modern-card shadow-sm mb-4">
        <div class="card-header">
            <h6 class="mb-0 fw-bold text-primary"><i class="bi bi-funnel-fill me-2"></i> Pilih Kelas & Tanggal</h6>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('absences.create') }}" method="GET" class="row g-3 align-items-end m-0">

                <div class="col-md-5">
                    <label class="form-label fw-bold small text-secondary">Pilih Kelas Yang Diajar</label>
                    <div class="input-group">
                        <span class="input-group-text rounded-start-3"><i class="bi bi-buildings"></i></span>
                        <select name="class_id" class="form-select rounded-end-3" onchange="this.form.submit()" required>
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($classRooms as $class)
                                <option value="{{ $class->id }}" {{ (string) $selectedClass === (string) $class->id ? 'selected' : '' }}>
                                    {{ $class->name }} ({{ $class->major }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-5">
                    <label class="form-label fw-bold small text-secondary">Tanggal Absensi</label>
                    <div class="input-group">
                        <span class="input-group-text rounded-start-3"><i class="bi bi-calendar-date"></i></span>
                        <input type="date" name="date" class="form-control rounded-end-3" value="{{ $selectedDate }}" onchange="this.form.submit()" required>
                    </div>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary fw-bold btn-action py-2">
                        <i class="bi bi-folder2-open me-1"></i> Buka Kelas
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- KARTU 2: DAFTAR SISWA & FORM ABSENSI -->
    @if($selectedClass && count($students) > 0)
        <div class="card modern-card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-ui-checks me-2"></i> Lembar Daftar Hadir Siswa ({{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }})</h6>
                    @if($existingAbsences->isNotEmpty())
                        <small class="text-info fw-semibold"><i class="bi bi-info-circle-fill me-1"></i> Menampilkan {{ $existingAbsences->count() }} catatan ketidakhadiran yang sudah tersimpan pada tanggal ini.</small>
                    @endif
                </div>
                <span class="badge bg-primary rounded-pill px-3 py-2"><i class="bi bi-people-fill me-1"></i> {{ count($students) }} Siswa Aktif</span>
            </div>

            <div class="card-body p-0">
                <form action="{{ route('absences.store') }}" method="POST" id="formAbsensi">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selectedClass }}">
                    <input type="hidden" name="date" value="{{ $selectedDate }}">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%" class="text-center text-secondary">No</th>
                                    <th width="12%" class="text-secondary">NIS</th>
                                    <th class="text-secondary">Nama Siswa</th>
                                    <th width="10%" class="text-center text-secondary">Gender</th>
                                    <th width="25%" class="text-center text-secondary">Status Kehadiran</th>
                                    <th width="22%" class="text-secondary">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $index => $student)
                                    @php
                                        $savedAbsence = $existingAbsences->get($student->id);
                                        $currentStatus = old("attendance.{$student->id}", $savedAbsence?->status ?? 'hadir');
                                        $currentNotes = old("notes.{$student->id}", $savedAbsence?->notes ?? '');
                                    @endphp
                                    <tr class="border-bottom border-light {{ $savedAbsence ? 'table-warning bg-opacity-25' : '' }}">
                                        <td class="text-center fw-medium text-secondary">{{ $index + 1 }}</td>
                                        <td class="text-muted font-monospace">{{ $student->nis }}</td>
                                        <td><span class="fw-bold text-dark">{{ $student->name }}</span></td>
                                        <td class="text-center">
                                            @if($student->gender === 'L')
                                                <span class="badge bg-light text-primary border border-primary px-2 rounded-2" title="Laki-laki">L</span>
                                            @else
                                                <span class="badge bg-light text-danger border border-danger px-2 rounded-2" title="Perempuan">P</span>
                                            @endif
                                        </td>

                                        <td class="text-center py-3">
                                            <div class="btn-group shadow-sm" role="group" aria-label="Status Absensi">
                                                <input type="radio" class="btn-check" name="attendance[{{ $student->id }}]" id="H_{{ $student->id }}" value="hadir" {{ $currentStatus === 'hadir' ? 'checked' : '' }} required>
                                                <label class="btn btn-outline-success" for="H_{{ $student->id }}" title="Hadir">H</label>

                                                <input type="radio" class="btn-check" name="attendance[{{ $student->id }}]" id="S_{{ $student->id }}" value="Sakit" {{ strcasecmp($currentStatus, 'Sakit') === 0 ? 'checked' : '' }}>
                                                <label class="btn btn-outline-warning text-dark" for="S_{{ $student->id }}" title="Sakit">S</label>

                                                <input type="radio" class="btn-check" name="attendance[{{ $student->id }}]" id="I_{{ $student->id }}" value="Izin" {{ strcasecmp($currentStatus, 'Izin') === 0 ? 'checked' : '' }}>
                                                <label class="btn btn-outline-primary" for="I_{{ $student->id }}" title="Izin">I</label>

                                                <input type="radio" class="btn-check" name="attendance[{{ $student->id }}]" id="A_{{ $student->id }}" value="Alpa" {{ strcasecmp($currentStatus, 'Alpa') === 0 ? 'checked' : '' }}>
                                                <label class="btn btn-outline-danger" for="A_{{ $student->id }}" title="Alpa (Tanpa Keterangan)">A</label>
                                            </div>
                                        </td>

                                        <td class="pe-4">
                                            <input type="text" name="notes[{{ $student->id }}]" value="{{ $currentNotes }}" class="form-control form-control-sm bg-light" placeholder="Opsional (Misal: Surat Dokter)" style="border-radius: 6px;">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="card-footer bg-white border-top-0 py-4 px-4 text-end">
                        <button type="submit" class="btn btn-primary btn-lg fw-bold px-5 btn-action shadow-sm" onclick="this.disabled=true; this.innerHTML='<span class=\'spinner-border spinner-border-sm me-2\'></span>Menyimpan...'; this.form.submit();">
                            <i class="bi bi-floppy-fill me-2"></i> Simpan Data Absensi
                        </button>
                    </div>
                </form>
            </div>
        </div>

    @elseif($selectedClass)
        <div class="alert alert-warning d-flex align-items-center shadow-sm border-0 py-4" style="border-radius: 12px;">
            <i class="bi bi-exclamation-triangle-fill fs-2 me-3 text-warning"></i>
            <div>
                <h5 class="fw-bold mb-1 text-dark">Kelas Masih Kosong!</h5>
                <span class="text-muted">Belum ada siswa aktif yang terdaftar di dalam kelas ini.</span>
            </div>
        </div>
    @endif

</div>
@endsection
