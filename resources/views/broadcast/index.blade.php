@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-8 mx-auto mt-4">
            <div class="card shadow-sm border-0" style="border-radius: 10px;">
                <div class="card-header bg-success text-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-whatsapp"></i> Broadcast WhatsApp Absensi</h5>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Teks di bawah ini di-<i>generate</i> secara otomatis berdasarkan tanggal hari ini dan daftar kelas di database. Anda bisa mengeditnya terlebih dahulu sebelum dikirim.
                    </div>
                    
                    <!-- Kotak Teks -->
                    <textarea id="waText" class="form-control mb-4" rows="15" style="font-family: monospace; font-size: 15px;">{{ $text }}</textarea>
                    
                    <!-- Tombol Aksi -->
                    <div class="d-flex gap-2">
                        <button onclick="copyText()" class="btn btn-secondary fw-bold px-4">
                            <i class="bi bi-clipboard"></i> Salin Teks
                        </button>
                        <a href="#" onclick="sendWA()" class="btn btn-success fw-bold px-4">
                            <i class="bi bi-send"></i> Buka di WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script Javascript untuk Tombol Copy dan WhatsApp -->
<script>
    // Fungsi untuk menyalin teks ke clipboard
    function copyText() {
        var copyText = document.getElementById("waText");
        copyText.select();
        copyText.setSelectionRange(0, 99999); // Untuk perangkat mobile
        navigator.clipboard.writeText(copyText.value);
        
        alert("Teks berhasil disalin! Anda tinggal mem-paste (tempel) di WhatsApp.");
    }

    // Fungsi untuk membuka WhatsApp otomatis membawa teks
    function sendWA() {
        var text = document.getElementById("waText").value;
        var encodedText = encodeURIComponent(text);
        
        // Membuka tab baru ke link web WA atau aplikasi WA desktop
        window.open("https://wa.me/?text=" + encodedText, "_blank");
    }
</script>
@endsection