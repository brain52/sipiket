<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Izin Masuk Kelas (Dispensasi)</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; line-height: 1.4; }
        .kop-surat { width: 100%; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 15px; }
        .kop-surat td { vertical-align: middle; }
        .kop-surat h2 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .kop-surat p { margin: 2px 0; font-size: 11px; }
        .judul { text-align: center; text-decoration: underline; font-size: 13px; margin: 15px 0; font-weight: bold; }
        .content-table { width: 100%; margin-bottom: 20px; }
        .content-table td { padding: 4px 0; vertical-align: top; }
        .content-table td.label { width: 30%; }
        .content-table td.titik { width: 3%; }
        .note { font-style: italic; margin-top: 10px; color: #555; }
        .ttd-container { width: 100%; margin-top: 30px; }
        .ttd-box { float: right; width: 40%; text-align: center; }
        .space { height: 50px; }
    </style>
</head>
<body>
    @php
        $schoolName = $globalAppName ?? 'SMK CANDRA NAYA';
        $schoolAddr = $globalSetting->school_address ?? 'Jl. Jemb. Besi II No.26, Kec. Tambora, DKI Jakarta 11320';
        $schoolCity = $globalSetting->school_city ?? 'Jakarta';
    @endphp

    <table class="kop-surat">
        <tr>
            <td style="width: 15%; text-align: center;">
                @if(file_exists(public_path('logo.png')))
                    <img src="{{ public_path('logo.png') }}" width="70" alt="Logo Sekolah">
                @endif
            </td>
            <td style="width: 85%; text-align: center;">
                <h2>SISTEM INFORMASI GURU PIKET</h2>
                <h2>{{ $schoolName }}</h2>
                @if($schoolAddr)
                    <p>{{ $schoolAddr }}</p>
                @endif
            </td>
        </tr>
    </table>

    <div class="judul">SURAT IZIN MASUK KELAS (DISPENSASI)</div>

    <p>Diberikan izin kepada siswa berikut untuk mengikuti Kegiatan Belajar Mengajar (KBM):</p>

    <table class="content-table">
        <tr>
            <td class="label">Nama Siswa</td>
            <td class="titik">:</td>
            <td class="value"><strong>{{ $lateness->student?->name ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIS</td>
            <td class="titik">:</td>
            <td class="value">{{ $lateness->student?->nis ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kelas</td>
            <td class="titik">:</td>
            <td class="value">{{ $lateness->student?->classRoom?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jam Kedatangan</td>
            <td class="titik">:</td>
            <td class="value" style="color: red; font-weight: bold;">{{ substr((string) $lateness->time_in, 0, 5) }} WIB</td>
        </tr>
        <tr>
            <td class="label">Alasan Terlambat</td>
            <td class="titik">:</td>
            <td class="value">{{ $lateness->reason }}</td>
        </tr>
    </table>

    <p class="note">* Catatan: Harap tunjukkan surat ini kepada Guru Mata Pelajaran saat memasuki ruang kelas.</p>

    <div class="ttd-container">
        <div class="ttd-box">
            <p>{{ $schoolCity }}, {{ \Carbon\Carbon::parse($lateness->date)->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Guru Piket,</p>
            <div class="space"></div>
            <p><strong>{{ $lateness->handler?->name ?? 'Petugas Piket' }}</strong></p>
        </div>
        <div style="clear: both;"></div>
    </div>

</body>
</html>
