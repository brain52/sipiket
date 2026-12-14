@extends('layouts.app')

@section('content')
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h4><i class="bi bi-camera-video"></i> Portal Absen PJJ SI PIKET</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('pjj.submit') }}" method="POST" id="formAbsen">
                        @csrf
                        
                        <!-- Input NIS & PIN -->
                        <div class="mb-3">
                            <label>Nomor Induk Siswa (NIS)</label>
                            <input type="text" name="nis" class="form-control" required placeholder="Contoh: 102938">
                        </div>
                        <div class="mb-3">
                            <label>PIN Kehadiran (Dari Guru)</label>
                            <input type="text" name="pin" class="form-control text-center fs-4 fw-bold" required placeholder="XXXXXX" maxlength="6">
                        </div>

                        <!-- Area Kamera Selfie -->
                        <div class="text-center mb-3">
                            <label class="d-block mb-2 fw-bold">Bukti Wajah (Selfie Live)</label>
                            <!-- Menampilkan video dari kamera -->
                            <video id="kamera" width="100%" height="auto" autoplay playsinline style="border-radius: 10px; background: #000;"></video>
                            
                            <!-- Canvas untuk menangkap gambar (Disembunyikan) -->
                            <canvas id="canvas" style="display:none;"></canvas>
                            
                            <!-- Input tersembunyi untuk menyimpan teks Base64 gambar -->
                            <input type="hidden" name="foto_selfie" id="foto_selfie" required>
                        </div>

                        <button type="button" onclick="ambilFotoDanSubmit()" class="btn btn-success w-100 fw-bold py-2">
                            <i class="bi bi-camera"></i> Ambil Foto & Hadir!
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // 1. Minta izin menyalakan kamera (Kamera depan untuk HP)
    const video = document.getElementById('kamera');
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" } })
        .then(function(stream) {
            video.srcObject = stream;
        })
        .catch(function(err) {
            alert("Gagal mengakses kamera! Pastikan Anda memberi izin kamera pada browser.");
        });

    // 2. Fungsi saat tombol ditekan
    function ambilFotoDanSubmit() {
        const canvas = document.getElementById('canvas');
        const context = canvas.getContext('2d');
        const form = document.getElementById('formAbsen');
        const inputFoto = document.getElementById('foto_selfie');

        // Samakan ukuran canvas dengan video
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;

        // Jepret video dan masukkan ke canvas
        context.drawImage(video, 0, 0, canvas.width, canvas.height);

        // Ubah gambar di canvas menjadi teks (Base64)
        const dataB64 = canvas.toDataURL('image/png');
        inputFoto.value = dataB64; // Masukkan teks rahasia gambar ke input hidden

        // Validasi form dasar
        if(document.getElementsByName('nis')[0].value === "" || document.getElementsByName('pin')[0].value === "") {
            alert("NIS dan PIN harus diisi!");
            return;
        }

        // Submit form otomatis
        form.submit();
    }
</script>
@endsection