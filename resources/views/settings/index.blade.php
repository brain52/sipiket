@extends('layouts.app')

@section('content')
<!-- Tambahkan CSS Leaflet untuk Peta -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>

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
        transition: all 0.3s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 15px rgba(13, 110, 253, 0.2);
    }
    .form-control:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.1);
    }
</style>

<div class="container-fluid pt-3 mb-5">
    
    <!-- HEADER -->
    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-gear-fill text-primary me-2"></i> Pengaturan Sistem</h4>
        <p class="text-muted mb-0 small">Atur parameter utama, koordinat GPS pusat, dan batas radius absensi guru.</p>
    </div>

    <form action="{{ route('settings.update') }}" method="POST">
        @csrf
        <div class="row align-items-stretch gy-4">
            
            <!-- BAGIAN KIRI: Form Input -->
            <div class="col-lg-6">
                <div class="card modern-card h-100">
                    <div class="card-header">
                        <h6 class="fw-bold text-secondary mb-0"><i class="bi bi-sliders text-secondary me-2"></i> Parameter Konfigurasi</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label fw-bold small text-secondary">Nama Sekolah / Aplikasi</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-building"></i></span>
                                    <input type="text" name="app_name" class="form-control border-start-0 ps-0 bg-light" value="{{ old('app_name', $setting->app_name) }}" required>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold small text-secondary">Tahun Ajaran Aktif</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-calendar-range"></i></span>
                                    <input type="text" name="current_academic_year" class="form-control border-start-0 ps-0 bg-light" value="{{ old('current_academic_year', $setting->current_academic_year ?? '2026/2027') }}" placeholder="2026/2027" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-secondary">Alamat Lengkap Sekolah <span class="fw-normal text-muted">(Ditampilkan di Kop Surat PDF)</span></label>
                            <input type="text" name="school_address" class="form-control bg-light" value="{{ old('school_address', $setting->school_address ?? '') }}" maxlength="255" placeholder="Contoh: Jl. Jemb. Besi II No.26, Kec. Tambora, DKI Jakarta 11320">
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold small text-secondary">Kota Surat</label>
                                <input type="text" name="school_city" class="form-control bg-light" value="{{ old('school_city', $setting->school_city ?? 'Jakarta') }}" maxlength="100" placeholder="Jakarta">
                            </div>
                            <div class="col-md-5 mb-3">
                                <label class="form-label fw-bold small text-secondary">Nama Kepsek / Kesiswaan <span class="fw-normal text-muted">(TTD PDF)</span></label>
                                <input type="text" name="principal_name" class="form-control bg-light" value="{{ old('principal_name', $setting->principal_name ?? '') }}" maxlength="150" placeholder="Opsional (Nama pejabat)">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold small text-secondary">NIP / NIY</label>
                                <input type="text" name="principal_nip" class="form-control bg-light" value="{{ old('principal_nip', $setting->principal_nip ?? '') }}" maxlength="50" placeholder="Opsional">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold small text-secondary">Latitude (Garis Lintang)</label>
                                <input type="text" name="school_lat" id="lat" class="form-control bg-light" value="{{ $setting->school_lat }}" required>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-bold small text-secondary">Longitude (Garis Bujur)</label>
                                <input type="text" name="school_lng" id="lng" class="form-control bg-light" value="{{ $setting->school_lng }}" required>
                            </div>
                        </div>
                        
                        <div class="mb-4 bg-light p-3 rounded-4 border border-light shadow-sm">
                            <button type="button" class="btn btn-info text-white fw-bold w-100 shadow-sm py-2 btn-action" style="border-radius: 10px;" id="btn-get-location">
                                <i class="bi bi-geo-alt-fill me-1"></i> Ambil Titik Koordinat Saya Saat Ini
                            </button>
                            <small class="text-muted d-block mt-2 text-center" style="font-size: 0.8rem;">
                                <i class="bi bi-info-circle me-1"></i> Gunakan tombol ini jika Anda sedang berada tepat di area titik pusat sekolah. Peta akan otomatis menyesuaikan.
                            </small>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label fw-bold small text-secondary">Radius Maksimal Absen (Meter)</label>
                                <div class="input-group shadow-sm" style="border-radius: 10px; overflow: hidden;">
                                    <span class="input-group-text bg-white border-end-0 text-primary"><i class="bi bi-broadcast"></i></span>
                                    <input type="number" name="max_radius" id="radius" class="form-control border-start-0 border-end-0" value="{{ old('max_radius', $setting->max_radius) }}" required>
                                    <span class="input-group-text bg-primary text-white fw-bold border-0 px-3">Meter</span>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold small text-secondary">Batas Jam Masuk Guru</label>
                                <div class="input-group shadow-sm" style="border-radius: 10px; overflow: hidden;">
                                    <span class="input-group-text bg-white border-end-0 text-danger"><i class="bi bi-alarm-fill"></i></span>
                                    <input type="time" name="teacher_late_time" class="form-control border-start-0" value="{{ old('teacher_late_time', substr((string) ($setting->teacher_late_time ?? '07:00'), 0, 5)) }}" required>
                                    <span class="input-group-text bg-light text-secondary fw-bold border-0">WIB</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BAGIAN KANAN: Preview Peta -->
            <div class="col-lg-6">
                <div class="card modern-card h-100" style="overflow: hidden;">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-secondary mb-0"><i class="bi bi-map-fill text-primary me-2"></i> Preview Area Absensi</h6>
                        <span class="badge bg-light text-primary border border-primary"><i class="bi bi-geo text-primary"></i> Live Map</span>
                    </div>
                    <div class="card-body p-0 d-flex flex-column bg-light">
                        <div id="mapPreview" style="flex-grow: 1; min-height: 380px; width: 100%; z-index: 1;"></div>
                    </div>
                </div>
            </div>
            
        </div>

        <!-- BAGIAN POIN & AMBANG SANKSI TATA TERTIB -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card modern-card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="fw-bold text-secondary mb-0"><i class="bi bi-shield-exclamation text-danger me-2"></i> Konfigurasi Poin Tata Tertib & Ambang Sanksi (SP1 / SP2 / SP3 / BK)</h6>
                        <a href="{{ route('violation-categories.index') }}" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3">
                            <i class="bi bi-journal-check me-1"></i> Kelola Master Tata Tertib
                        </a>
                    </div>
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-3 p-3 bg-light rounded-3 border ps-5">
                            <input type="hidden" name="show_violation_points" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="showViolationPointsSwitch" name="show_violation_points" value="1" {{ old('show_violation_points', $setting->show_violation_points ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold text-dark" for="showViolationPointsSwitch">
                                Tampilkan Poin Pelanggaran & Status Sanksi (SP1 / SP2 / SP3 / BK) di Antarmuka & PDF
                            </label>
                            <small class="d-block text-muted mt-1">
                                Biarkan <strong>Nonaktif</strong> apabila sekolah belum menerapkan bobot poin tata tertib. Saat diaktifkan, akumulasi poin dan lencana peringatan (SP1/SP2/SP3/BK) otomatis muncul di Profil Siswa, Laporan Wali Kelas, dan Rapor PDF.
                            </small>
                        </div>

                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <label class="form-label fw-bold small text-secondary">Ambang Poin SP 1</label>
                                <div class="input-group">
                                    <input type="number" name="sp1_threshold" class="form-control bg-light" value="{{ old('sp1_threshold', $setting->sp1_threshold ?? 25) }}" min="1" max="1000" required>
                                    <span class="input-group-text bg-info text-dark fw-bold">Poin</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label fw-bold small text-secondary">Ambang Poin SP 2</label>
                                <div class="input-group">
                                    <input type="number" name="sp2_threshold" class="form-control bg-light" value="{{ old('sp2_threshold', $setting->sp2_threshold ?? 50) }}" min="1" max="1000" required>
                                    <span class="input-group-text bg-warning text-dark fw-bold">Poin</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label fw-bold small text-secondary">Ambang Poin SP 3</label>
                                <div class="input-group">
                                    <input type="number" name="sp3_threshold" class="form-control bg-light" value="{{ old('sp3_threshold', $setting->sp3_threshold ?? 75) }}" min="1" max="1000" required>
                                    <span class="input-group-text bg-danger text-white fw-bold">Poin</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label fw-bold small text-secondary">Panggilan Ortu / BK</label>
                                <div class="input-group">
                                    <input type="number" name="bk_threshold" class="form-control bg-light" value="{{ old('bk_threshold', $setting->bk_threshold ?? 100) }}" min="1" max="1000" required>
                                    <span class="input-group-text bg-dark text-white fw-bold">Poin</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BAGIAN BAWAH: Tombol Simpan -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card modern-card bg-transparent shadow-none border-0 mb-4">
                    <div class="card-body p-0">
                        <button type="submit" class="btn btn-primary btn-lg btn-action fw-bold w-100 shadow-sm py-3 d-flex justify-content-center align-items-center gap-2" style="border-radius: 12px;">
                            <i class="bi bi-floppy-fill fs-5"></i> SIMPAN PENGATURAN GPS & SISTEM
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Tambahkan JS Leaflet untuk Peta -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const latInput = document.getElementById('lat');
        const lngInput = document.getElementById('lng');
        const radiusInput = document.getElementById('radius');
        const btnGetLoc = document.getElementById('btn-get-location');

        let currentLat = parseFloat(latInput.value) || -6.2088;
        let currentLng = parseFloat(lngInput.value) || 106.8456;
        let currentRadius = parseFloat(radiusInput.value) || 100;

        const map = L.map('mapPreview').setView([currentLat, currentLng], 17);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        }).addTo(map);

        let marker = L.marker([currentLat, currentLng]).addTo(map);
        let circle = L.circle([currentLat, currentLng], {
            color: '#0d6efd',
            fillColor: '#0d6efd',
            fillOpacity: 0.2,
            radius: currentRadius
        }).addTo(map);

        function updateMapPreview(lat, lng, radius) {
            const newLatLng = new L.LatLng(lat, lng);
            marker.setLatLng(newLatLng);
            circle.setLatLng(newLatLng);
            circle.setRadius(radius);
            map.setView(newLatLng, 17); 
        }

        latInput.addEventListener('input', function() { updateMapPreview(this.value, lngInput.value, radiusInput.value); });
        lngInput.addEventListener('input', function() { updateMapPreview(latInput.value, this.value, radiusInput.value); });
        radiusInput.addEventListener('input', function() { updateMapPreview(latInput.value, lngInput.value, this.value); });

        btnGetLoc.addEventListener('click', function() {
            // Perbaikan Ikon Loading
            btnGetLoc.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Mendeteksi Lokasi...';
            btnGetLoc.classList.add('disabled');
            
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const newLat = position.coords.latitude;
                    const newLng = position.coords.longitude;
                    const newRadius = parseFloat(radiusInput.value) || 100;
                    
                    latInput.value = newLat;
                    lngInput.value = newLng;
                    updateMapPreview(newLat, newLng, newRadius);

                    // Perbaikan Ikon Sukses
                    btnGetLoc.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Koordinat Berhasil Diperbarui!';
                    btnGetLoc.classList.replace('btn-info', 'btn-success');
                    btnGetLoc.classList.remove('disabled');
                    
                    setTimeout(() => {
                        // Kembali ke Tampilan Semula
                        btnGetLoc.innerHTML = '<i class="bi bi-geo-alt-fill me-1"></i> Ambil Titik Koordinat Saya Saat Ini';
                        btnGetLoc.classList.replace('btn-success', 'btn-info');
                    }, 3000);
                }, function(error) {
                    alert('Gagal mengambil lokasi! Pastikan GPS/Location menyala di perangkat Anda.');
                    btnGetLoc.innerHTML = '<i class="bi bi-geo-alt-fill me-1"></i> Ambil Titik Koordinat Saya Saat Ini';
                    btnGetLoc.classList.remove('disabled');
                }, { enableHighAccuracy: true });
            } else {
                alert('Browser tidak mendukung GPS.');
            }
        });
    });
</script>
@endsection