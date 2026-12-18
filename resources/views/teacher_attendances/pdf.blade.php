<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Presensi Guru</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #333; line-height: 1.4; }
        .kop-surat { width: 100%; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 15px; }
        .kop-surat td { vertical-align: middle; text-align: center; }
        .kop-surat h2 { margin: 0; font-size: 15px; text-transform: uppercase; }
        .kop-surat p { margin: 2px 0; font-size: 10px; }
        .judul { text-align: center; text-decoration: underline; font-size: 13px; margin: 12px 0 4px 0; font-weight: bold; text-transform: uppercase; }
        .periode { text-align: center; font-size: 11px; margin-bottom: 15px; }
        .table-data { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table-data th, .table-data td { border: 1px solid #000; padding: 6px; text-align: left; }
        .table-data th { background-color: #f2f2f2; text-align: center; }
        .text-center { text-align: center; }
        .ttd-container { width: 100%; margin-top: 25px; }
        .ttd-box { float: right; width: 42%; text-align: center; }
        .space { height: 50px; }
    </style>
</head>
<body>
    @php
        $schoolName = $globalAppName ?? 'SMK CANDRA NAYA';
        $schoolAddr = $globalSetting->school_address ?? 'Jl. Jemb. Besi II No.26, Kec. Tambora, DKI Jakarta 11320';
        $schoolCity = $globalSetting->school_city ?? 'Jakarta';
        $principalName = !empty($globalSetting->principal_name) ? $globalSetting->principal_name : '_______________________';
        $principalNip = $globalSetting->principal_nip ?? null;
    @endphp

    <table class="kop-surat">
        <tr>
            <td style="width: 15%;">
                @if(file_exists(public_path('logo.png')))
                    <img src="{{ public_path('logo.png') }}" width="65" alt="Logo Sekolah">
                @endif
            </td>
            <td style="width: 85%;">
                <h2>SISTEM INFORMASI KEHADIRAN &amp; KETERTIBAN</h2>
                <h2>{{ $schoolName }}</h2>
                @if($schoolAddr)
                    <p>{{ $schoolAddr }}</p>
                @endif
            </td>
        </tr>
    </table>

    <div class="judul">LAPORAN REKAPITULASI PRESENSI KEHADIRAN GURU &amp; STAF</div>
    <div class="periode">
        Filter: <strong>{{ $filterLabel }}</strong><br>
        Periode: {{ \Carbon\Carbon::parse($startDate)->locale('id')->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->locale('id')->translatedFormat('d F Y') }}
    </div>

    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 13%;">Tanggal</th>
                <th style="width: 24%;">Nama Guru / Staf</th>
                <th style="width: 12%;">Jam Masuk</th>
                <th style="width: 12%;">Jam Pulang</th>
                <th style="width: 14%;">Status</th>
                <th style="width: 20%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ \Carbon\Carbon::parse($item->date)->format('d-m-Y') }}</td>
                    <td>{{ $item->user?->name ?? 'User Terhapus' }}</td>
                    <td class="text-center">{{ $item->clock_in ? substr((string) $item->clock_in, 0, 5) . ' WIB' : '-' }}</td>
                    <td class="text-center">{{ $item->clock_out ? substr((string) $item->clock_out, 0, 5) . ' WIB' : '-' }}</td>
                    <td class="text-center">{{ strtoupper($item->status) }}</td>
                    <td>{{ $item->lateness_reason ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data presensi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd-container">
        <div class="ttd-box">
            <p>{{ $schoolCity }}, {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Mengetahui,</p>
            <p>Kepala Sekolah / Kepegawaian</p>
            <div class="space"></div>
            <p style="font-weight: bold; text-decoration: underline; margin-bottom: 2px;">{{ $principalName }}</p>
            @if($principalNip)
                <p style="margin-top: 0;">NIP/NIY. {{ $principalNip }}</p>
            @endif
        </div>
        <div style="clear: both;"></div>
    </div>
</body>
</html>
