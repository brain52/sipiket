@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 10px;">
                <div class="card-header text-white fw-bold py-3" style="background-color: #0d6efd;">
                    Form Pencatatan Keterlambatan
                </div>
                <div class="card-body p-4">
                    
                    <div class="mb-4 text-center p-3 bg-light" style="border-radius: 10px; border: 2px dashed #dee2e6;">
                        <p class="text-muted mb-2 small">Punya kartu pelajar dengan Barcode/QR Code NIS?</p>
                        <button type="button" class="btn btn-outline-primary fw-bold" id="btn-scan" onclick="startScanner()">
                            📷 Scan Kartu Pelajar
                        </button>
                        
                        <div id="reader" class="mx-auto mt-2" style="max-width: 400px; display: none; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);"></div>
                        
                        <button type="button" class="btn btn-sm btn-danger mt-3" id="btn-stop-scan" onclick="stopScanner()" style="display: none;">
                            Tutup Kamera
                        </button>
                    </div>
                    <hr>

                    <form action="{{ route('latenesses.store') }}" method="POST">
                        @csrf
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Pilih Siswa</label>
                            <select name="student_id" id="student_select" class="form-select pencarian-siswa" required>
                                <option value="">-- Silakan Cari & Pilih Siswa --</option>
                                @foreach($students as $s)
                                    <option value="{{ $s->id }}" data-nis="{{ $s->nis }}">
                                        {{ $s->nis }} - {{ $s->name }} ({{ $s->classRoom->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Alasan Terlambat</label>
                            <textarea name="reason" id="reason_input" class="form-control" rows="3" placeholder="Contoh: Terjebak macet, bangun kesiangan..." required></textarea>
                        </div>

                        <div class="d-grid mt-2">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold">Simpan Data & Cetak Surat</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<script>
    let html5QrcodeScanner;

    function startScanner() {
        document.getElementById('btn-scan').style.display = 'none';
        document.getElementById('reader').style.display = 'block';
        document.getElementById('btn-stop-scan').style.display = 'inline-block';

        // Konfigurasi Scanner
        html5QrcodeScanner = new Html5QrcodeScanner(
            "reader",
            { fps: 10, qrbox: {width: 250, height: 250} },
            /* verbose= */ false
        );

        html5QrcodeScanner.render(onScanSuccess, onScanFailure);
    }

    function stopScanner() {
        if (html5QrcodeScanner) {
            html5QrcodeScanner.clear().then(() => {
                document.getElementById('reader').style.display = 'none';
                document.getElementById('btn-stop-scan').style.display = 'none';
                document.getElementById('btn-scan').style.display = 'inline-block';
                document.getElementById('btn-scan').innerText = '📷 Scan Ulang Kartu';
                document.getElementById('btn-scan').className = 'btn btn-outline-primary fw-bold';
            });
        }
    }

    // FUNGSI JIKA BARCODE BERHASIL TERBACA
    function onScanSuccess(decodedText, decodedResult) {
        let selectElement = document.getElementById('student_select');
        let options = selectElement.options;
        let isFound = false;

        // Cari siswa yang NIS-nya sama dengan teks hasil scan
        for (let i = 0; i < options.length; i++) {
            if (options[i].getAttribute('data-nis') === decodedText) {
                selectElement.value = options[i].value;
                isFound = true;
                
                // Memicu event 'change' agar plugin seperti Select2 (jika dipakai) ikut berubah
                selectElement.dispatchEvent(new Event('change'));
                if(typeof jQuery !== 'undefined') { $(selectElement).trigger('change'); }
                break;
            }
        }

        if (isFound) {
            playBeep(); // Bunyikan suara Beep
            stopScanner(); // Matikan kamera
            
            // Ubah tombol jadi sukses
            let btnScan = document.getElementById('btn-scan');
            btnScan.innerText = '✅ NIS ('+ decodedText +') Ditemukan!';
            btnScan.className = 'btn btn-success fw-bold text-white';
            
            // Otomatis arahkan kursor ke kotak Alasan
            document.getElementById('reason_input').focus();
        } else {
            alert("Siswa dengan NIS " + decodedText + " tidak ditemukan di sistem!");
        }
    }

    // Fungsi abaikan jika kamera sedang mencari (belum ketemu)
    function onScanFailure(error) {
        // Biarkan kosong
    }

    // Fungsi membuat suara Beep pendek
    function playBeep() {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(800, audioCtx.currentTime); // Frekuensi 800 Hz
        oscillator.connect(audioCtx.destination);
        oscillator.start();
        oscillator.stop(audioCtx.currentTime + 0.1); // Durasi beep 0.1 detik
    }
</script>
@endsection