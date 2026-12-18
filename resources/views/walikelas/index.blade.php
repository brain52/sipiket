@extends('layouts.app')

@section('content')

<style>
    .student-link {
        color: #212529;
        text-decoration: none;
        transition: all 0.2s ease-in-out;
        display: inline-flex;
        align-items: center;
    }
    .student-link:hover {
        color: #0d6efd;
        text-decoration: underline;
    }
    .student-link .hover-icon {
        font-size: 0.75rem;
        opacity: 0;
        transform: translateX(-5px);
        transition: all 0.2s ease-in-out;
    }
    .student-link:hover .hover-icon {
        opacity: 1;
        transform: translateX(0);
    }
</style>

<div class="container-fluid pt-2">
    <div class="mb-4">
        <h4 class="fw-bold text-secondary mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i> Laporan Kelasku: {{ $kelas->name }}</h4>
        <p class="text-muted small mb-0">Pantau rekapitulasi kedisiplinan, kehadiran, dan komunikasi orang tua siswa di kelas Anda. <span class="fw-bold text-info">Klik nama siswa untuk melihat detail profil.</span></p>
    </div>

    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-dark">
                        <tr>
                            <th class="ps-4">No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th class="text-center">Keterlambatan</th>
                            <th class="text-center">Pelanggaran</th>
                            @if($showViolationPoints ?? false)
                                <th class="text-center">Poin & Status</th>
                            @endif
                            <th class="text-center">Ketidakhadiran</th>
                            <th class="text-center">WA Orang Tua</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $index => $student)
                        @php
                            $pts = (int) ($student->violation_points_sum ?? 0);
                            $sanction = \App\Models\Setting::evaluateSanction($pts, $globalSetting ?? null);
                            $waWaliMsg = "Yth. Bapak/Ibu Orang Tua/Wali dari *{$student->name}* (Kelas *{$kelas->name}*), saya Wali Kelas dari *" . ($globalAppName ?? 'SI PIKET SMK') . "* ingin menginformasikan rekap kehadiran/kedisiplinan putra/putri Bapak/Ibu (Terlambat: {$student->latenesses_count}x, Pelanggaran: {$student->violations_count}x, Tidak Hadir: {$student->absences_count} hari). Terima kasih.";
                            $waWaliUrl = $student->whatsappParentUrl($waWaliMsg);
                        @endphp
                        <tr>
                            <td class="ps-4">{{ $index + 1 }}</td>
                            <td class="fw-bold text-secondary">{{ $student->nis }}</td>

                            <td class="fw-bold">
                                <a href="{{ route('students.show', $student->id) }}" class="student-link" title="Lihat Profil {{ $student->name }}">
                                    {{ $student->name }}
                                    <i class="bi bi-box-arrow-up-right ms-2 hover-icon text-primary"></i>
                                </a>
                            </td>

                            <td class="text-center">
                                <span class="badge {{ $student->latenesses_count > 0 ? 'bg-warning text-dark' : 'bg-light text-secondary' }} rounded-pill px-3 shadow-sm">
                                    {{ $student->latenesses_count }} Kali
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $student->violations_count > 0 ? 'bg-danger' : 'bg-light text-secondary' }} rounded-pill px-3 shadow-sm">
                                    {{ $student->violations_count }} Kali
                                </span>
                            </td>
                            @if($showViolationPoints ?? false)
                                <td class="text-center">
                                    <span class="badge {{ $sanction['badge'] }} rounded-pill px-3 shadow-sm">
                                        {{ $pts }} Poin &bull; {{ $sanction['label'] }}
                                    </span>
                                </td>
                            @endif
                            <td class="text-center">
                                <span class="badge {{ $student->absences_count > 0 ? 'bg-info text-dark' : 'bg-light text-secondary' }} rounded-pill px-3 shadow-sm">
                                    {{ $student->absences_count }} Hari
                                </span>
                            </td>
                            <td class="text-center">
                                @if($waWaliUrl)
                                    <a href="{{ $waWaliUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold">
                                        <i class="bi bi-whatsapp me-1"></i> Hubungi Ortu
                                    </a>
                                @else
                                    <span class="text-muted small fst-italic">Belum diisi</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ ($showViolationPoints ?? false) ? 8 : 7 }}" class="text-center text-muted py-5">
                                <i class="bi bi-emoji-smile fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                Belum ada data siswa di kelas ini.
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
