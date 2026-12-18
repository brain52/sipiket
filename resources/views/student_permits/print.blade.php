<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Izin Keluar Sekolah</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; color: #000; }
        .surat-container { max-width: 500px; margin: 0 auto; border: 2px solid #000; padding: 20px; border-radius: 8px; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h3, .header h4 { margin: 5px 0; }
        .content { font-size: 14px; line-height: 1.6; }
        .row-data { display: flex; margin-bottom: 8px; }
        .label { width: 140px; font-weight: bold; }
        .titik-dua { width: 20px; }
        .value { flex: 1; border-bottom: 1px dotted #000; }
        .footer { display: flex; justify-content: space-between; margin-top: 40px; text-align: center; }
        .ttd-box { width: 45%; }
        .ttd-box p { margin-bottom: 60px; }
        /* Hilangkan elemen web saat dicetak di kertas */
        @media print {
            body { padding: 0; }
            .surat-container { border: none; max-width: 100%; }
        }
    </style>
</head>
<body onload="window.print()"> <div class="surat-container">
        <div class="header">
            <h3>SURAT IZIN MENINGGALKAN SEKOLAH</h3>
            <h4>{{ $globalAppName ?? 'SI PIKET SMK' }}</h4>
            @if(!empty($globalSetting->school_address))
                <small>{{ $globalSetting->school_address }}</small>
            @endif
        </div>
        
        <div class="content">
            <p>Diberikan izin kepada siswa/i di bawah ini untuk meninggalkan lingkungan sekolah pada saat jam pelajaran berlangsung:</p>
            
            <div class="row-data">
                <div class="label">Nama Siswa</div>
                <div class="titik-dua">:</div>
                <div class="value">{{ $permit->student?->name }}</div>
            </div>
            <div class="row-data">
                <div class="label">Kelas</div>
                <div class="titik-dua">:</div>
                <div class="value">{{ $permit->student?->classRoom?->name }}</div>
            </div>
            <div class="row-data">
                <div class="label">Jenis Izin</div>
                <div class="titik-dua">:</div>
                <div class="value">
                    {{ $permit->type == 'keluar_sebentar' ? 'Keluar Sementara (Kembali)' : 'Pulang Cepat (Tidak Kembali)' }}
                </div>
            </div>
            <div class="row-data">
                <div class="label">Keperluan / Alasan</div>
                <div class="titik-dua">:</div>
                <div class="value">{{ $permit->reason }}</div>
            </div>
            <div class="row-data">
                <div class="label">Jam Keluar</div>
                <div class="titik-dua">:</div>
                <div class="value">{{ \Carbon\Carbon::parse($permit->leave_time)->format('H:i') }} WIB</div>
            </div>
        </div>

        <div class="footer">
            <div class="ttd-box">
                <p>Petugas Satpam</p>
                <strong>(...............................)</strong>
            </div>
            <div class="ttd-box">
                <p>Guru Piket,</p>
                <strong>{{ $permit->handler?->name ?? '(...............................)' }}</strong>
            </div>
        </div>
    </div>

</body>
</html>