@extends('layouts.app')

@section('content')

<!-- === CSS TAMBAHAN UNTUK UI KELAS ENTERPRISE === -->
<style>
    .absen-header {
        background: linear-gradient(135deg, #0d6efd 0%, #0043a6 100%);
        border-radius: 15px 15px 0 0;
    }
    .digital-clock {
        letter-spacing: 2px;
        font-weight: 800;
        color: #1e293b;
    }
    .alert-rounded {
        border-radius: 12px;
    }
    .btn-absen {
        border-radius: 12px;
        transition: all 0.3s ease;
    }
    .btn-absen:hover:not(:disabled) {
        transform: translateY(-3px);
    }
    .btn-absen-primary:hover:not(:disabled) {
        box-shadow: 0 10px 20px rgba(13, 110, 253, 0.3) !important;
    }
    .btn-absen-danger:hover:not(:disabled) {
        box-shadow: 0 10px 20px rgba(220, 53, 69, 0.3) !important;
    }
</style>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 mt-4 mb-5">
            <div class="card shadow-lg border-0" style="border-radius: 15px;">
                
                <!-- HEADER DENGAN GRADASI -->
                <div class="card-header absen-header text-white text-center py-4 border-0">
                    <h4 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2"></i> Absensi Kehadiran Guru</h4>
                    <p class="mb-0 mt-1" style="opacity: 0.9;">{{ \Carbon\Carbon::parse($now)->translatedFormat('l, d F Y') }}</p>
                </div>

                <div class="card-body p-5 text-center">

                    <!-- ========================================================================= -->
                    <!-- KONDISI 1: BELUM ABSEN SAMA SEKALI (TAMPILKAN CLOCK IN)                   -->
                    <!-- ========================================================================= -->
                    @if(!$attendance)
                        <h1 class="display-3 digital-clock mb-4" id="realtime-clock">{{ \Carbon\Carbon::parse($now)->format('H:i:s') }}</h1>

                        @if($isLate)
                        <div class="alert alert-danger shadow-sm border-0 mb-4 text-start alert-rounded">
                            <strong><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i> Perhatian:</strong> Anda melewati batas waktu absensi (07:00 WIB). Silakan isi alasan keterlambatan Anda di bawah ini.
                        </div>
                        @else
                        <div class="alert alert-info shadow-sm border-0 mb-4 alert-rounded">
                            <i class="bi bi-info-circle-fill text-info me-2"></i> Anda datang <strong>Tepat Waktu</strong>. Silakan klik tombol di bawah untuk mencatat kehadiran.
                        </div>
                        @endif

                        <form action="{{ route('teacher_attendances.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tipe_absen" value="masuk">

                            @if($isLate)
                            <div class="mb-4 text-start">
                                <label class="form-label fw-bold text-secondary small">Alasan Keterlambatan <span class="text-danger">*</span></label>
                                <textarea name="lateness_reason" class="form-control alert-rounded @error('lateness_reason') is-invalid @enderror" rows="2" placeholder="Contoh: Macet di jalan raya, ban bocor, dll..." required></textarea>
                                @error('lateness_reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            @endif

                            <!-- Input Hidden GPS -->
                            <input type="hidden" name="latitude" id="latitude">
                            <input type="hidden" name="longitude" id="longitude">

                            <!-- Indikator GPS -->
                            <div class="alert alert-secondary shadow-sm mb-4 text-start border-0 alert-rounded" id="location-box" role="alert">
                                <div class="d-flex align-items-center">
                                    <div class="spinner-border spinner-border-sm me-3 text-secondary" role="status" id="location-spinner"></div>
                                    <div id="location-status" class="mb-0 fw-bold small text-secondary">
                                        Mendeteksi lokasi Anda... Mohon izinkan akses GPS.
                                    </div>
                                </div>
                            </div>

                            <button type="submit" id="btn-submit-absen" class="btn btn-primary btn-absen btn-absen-primary btn-lg w-100 fw-bold shadow-sm p-3 d-flex justify-content-center align-items-center gap-2" disabled>
                                <i class="bi bi-fingerprint fs-4"></i> CATAT KEHADIRAN (CLOCK IN)
                            </button>
                        </form>

                    <!-- ========================================================================= -->
                    <!-- KONDISI 2: SUDAH ABSEN MASUK, TAPI BELUM ABSEN PULANG (TAMPILKAN CLOCK OUT)-->
                    <!-- ========================================================================= -->
                    @elseif($attendance && !$attendance->clock_out)
                        <div class="alert alert-success border-0 shadow-sm p-3 mb-4 text-start alert-rounded">
                            <i class="bi bi-check-circle-fill text-success me-2"></i> Berhasil Absen Masuk pada: <strong>{{ \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') }} WIB</strong>
                        </div>

                        <h1 class="display-3 digital-clock mb-4" id="realtime-clock">{{ \Carbon\Carbon::parse($now)->format('H:i:s') }}</h1>

                        <div class="alert alert-warning shadow-sm border-0 mb-4 alert-rounded text-start">
                            <i class="bi bi-bell-fill text-warning me-2"></i> Jam kerja akan segera berakhir. Silakan klik tombol di bawah untuk mencatat kepulangan Anda.
                        </div>

                        <form action="{{ route('teacher_attendances.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tipe_absen" value="pulang">

                            <!-- Input Hidden GPS -->
                            <input type="hidden" name="latitude" id="latitude">
                            <input type="hidden" name="longitude" id="longitude">

                            <!-- Indikator GPS -->
                            <div class="alert alert-secondary shadow-sm mb-4 text-start border-0 alert-rounded" id="location-box" role="alert">
                                <div class="d-flex align-items-center">
                                    <div class="spinner-border spinner-border-sm me-3 text-secondary" role="status" id="location-spinner"></div>
                                    <div id="location-status" class="mb-0 fw-bold small text-secondary">
                                        Mendeteksi lokasi Anda... Mohon izinkan akses GPS.
                                    </div>
                                </div>
                            </div>

                            <button type="submit" id="btn-submit-absen" class="btn btn-danger btn-absen btn-absen-danger btn-lg w-100 fw-bold shadow-sm p-3 d-flex justify-content-center align-items-center gap-2" disabled>
                                <i class="bi bi-fingerprint fs-4"></i> CATAT KEPULANGAN (CLOCK OUT)
                            </button>
                        </form>

                    <!-- ========================================================================= -->
                    <!-- KONDISI 3: SUDAH ABSEN MASUK DAN PULANG (TAMPILKAN SUKSES)                -->
                    <!-- ========================================================================= -->
                    @else
                        <div class="alert alert-light border-0 shadow-sm p-4 text-center alert-rounded mb-0">
                            <div class="bg-success rounded-circle d-inline-flex justify-content-center align-items-center mb-3 shadow-sm" style="width: 80px; height: 80px;">
                                <i class="bi bi-check-lg text-white" style="font-size: 3rem;"></i>
                            </div>
                            <h4 class="fw-bold text-dark">Absensi Hari Ini Selesai!</h4>
                            
                            <div class="mt-4 pt-3 border-top text-start">
                                <p class="mb-2"><i class="bi bi-box-arrow-in-right text-primary me-2"></i> Waktu Datang: <strong>{{ \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') }} WIB</strong></p>
                                <p class="mb-0"><i class="bi bi-box-arrow-right text-danger me-2"></i> Waktu Pulang: <strong>{{ \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') }} WIB</strong></p>
                            </div>

                            <p class="mt-4 mb-0 text-muted small">Terima kasih atas dedikasi Anda hari ini. Selamat beristirahat!</p>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script Jam Bergerak Real-Time -->
<script>
    setInterval(function() {
        var date = new Date();
        var h = String(date.getHours()).padStart(2, '0');
        var m = String(date.getMinutes()).padStart(2, '0');
        var s = String(date.getSeconds()).padStart(2, '0');
        var clockElement = document.getElementById('realtime-clock');
        if (clockElement) {
            clockElement.innerHTML = h + ':' + m + ':' + s;
        }
    }, 1000);
</script>

<!-- Script Pelacak GPS (Bisa Dipakai Untuk Masuk & Pulang) -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const submitBtn = document.getElementById('btn-submit-absen');
        const locationStatus = document.getElementById('location-status');
        const locationBox = document.getElementById('location-box');
        const locationSpinner = document.getElementById('location-spinner');

        // Pastikan script hanya jalan jika form absen (tombol) sedang dirender
        if (submitBtn) {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        latInput.value = position.coords.latitude;
                        lngInput.value = position.coords.longitude;
                        
                        locationBox.classList.replace('alert-secondary', 'alert-success');
                        locationStatus.classList.replace('text-secondary', 'text-success');
                        locationSpinner.style.display = 'none'; 
                        
                        // Emoji dihapus, diganti dengan tag Bootstrap Icon
                        locationStatus.innerHTML = '<i class="bi bi-geo-alt-fill me-1"></i> Lokasi terdeteksi! Anda sudah bisa melakukan absen.';
                        
                        submitBtn.disabled = false; 
                    },
                    function(error) {
                        let msg = "Gagal melacak lokasi. ";
                        if (error.code == 1) {
                            msg = "Akses GPS ditolak! Anda wajib mengizinkan akses lokasi di pengaturan browser.";
                        } else if (error.code == 2) {
                            msg = "Sinyal GPS tidak tersedia atau lemah.";
                        } else if (error.code == 3) {
                            msg = "Waktu permintaan lokasi habis. Coba refresh halaman.";
                        }
                        
                        locationBox.classList.replace('alert-secondary', 'alert-danger');
                        locationStatus.classList.replace('text-secondary', 'text-danger');
                        locationSpinner.style.display = 'none'; 
                        
                        // Emoji dihapus, diganti dengan tag Bootstrap Icon
                        locationStatus.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + msg;
                    },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                );
            } else {
                locationSpinner.style.display = 'none';
                locationBox.classList.replace('alert-secondary', 'alert-warning');
                
                // Emoji dihapus, diganti dengan tag Bootstrap Icon
                locationStatus.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> Browser atau HP Anda tidak mendukung fitur lokasi.';
            }
        }
    });
</script>
@endsection