@extends('layouts.app')

@section('content')

<!-- === CSS KHUSUS UNTUK EFEK HOVER NAMA SISWA === -->
<style>
    .student-link {
        color: #212529; /* Warna teks default gelap */
        text-decoration: none;
        transition: all 0.2s ease-in-out;
        display: inline-flex;
        align-items: center;
    }
    .student-link:hover {
        color: #0d6efd; /* Berubah biru saat di-hover */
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
        <p class="text-muted small">Pantau rekapitulasi kedisiplinan dan kehadiran siswa di kelas Anda. <span class="fw-bold text-info">Klik nama siswa untuk melihat detail profil.</span></p>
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
                            <th class="text-center">Ketidakhadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $index => $student)
                        <tr>
                            <td class="ps-4">{{ $index + 1 }}</td>
                            <td class="fw-bold text-secondary">{{ $student->nis }}</td>
                            
                            <!-- ===== BAGIAN NAMA SISWA YANG BISA DIKLIK ===== -->
                            <td class="fw-bold">
                                <a href="{{ route('students.show', $student->id) }}" class="student-link" title="Lihat Profil {{ $student->name }}">
                                    {{ $student->name }} 
                                    <i class="bi bi-box-arrow-up-right ms-2 hover-icon text-primary"></i>
                                </a>
                            </td>
                            <!-- ============================================== -->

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
                            <td class="text-center">
                                <span class="badge {{ $student->absences_count > 0 ? 'bg-info text-dark' : 'bg-light text-secondary' }} rounded-pill px-3 shadow-sm">
                                    {{ $student->absences_count }} Hari
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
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