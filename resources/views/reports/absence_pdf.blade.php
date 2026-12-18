<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Ketidakhadiran Siswa</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; line-height: 1.4; }
        .kop-surat { width: 100%; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 15px; }
        .kop-surat td { vertical-align: middle; text-align: center; }
        .kop-surat h2 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .kop-surat p { margin: 2px 0; font-size: 11px; }
        .header { text-align: center; margin-bottom: 15px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th, table.data td { border: 1px solid #000; padding: 6px 8px; text-align: left; }
        table.data th { background-color: #f2f2f2; text-align: center; }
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
                    <img src="{{ public_path('logo.png') }}" width="70" alt="Logo Sekolah">
                @endif
            </td>
            <td style="width: 85%;">
                <h2>SISTEM INFORMASI GURU PIKET</h2>
                <h2>{{ $schoolName }}</h2>
                @if($schoolAddr)
                    <p>{{ $schoolAddr }}</p>
                @endif
            </td>
        </tr>
    </table>

    <div class="header">
        <h3 style="margin: 0 0 4px 0; text-decoration: underline;">LAPORAN KETIDAKHADIRAN SISWA</h3>
        <p style="margin: 0;">Periode: {{ \Carbon\Carbon::parse($start_date)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($end_date)->format('d/m/Y') }}</p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 13%;">Tanggal</th>
                <th style="width: 24%;">Nama Siswa</th>
                <th style="width: 10%;">Kelas</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 20%;">Keterangan</th>
                <th style="width: 18%;">Petugas Piket</th>
            </tr>
        </thead>
        <tbody>
            @forelse($absences as $index => $a)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="text-center">{{ \Carbon\Carbon::parse($a->date)->format('d-m-Y') }}</td>
                <td>{{ $a->student?->name ?? '-' }}</td>
                <td class="text-center">{{ $a->student?->classRoom?->name ?? '-' }}</td>
                <td class="text-center">{{ $a->status }}</td>
                <td>{{ $a->notes ?? '-' }}</td>
                <td>{{ $a->handler?->name ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada data ketidakhadiran pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd-container">
        <div class="ttd-box">
            <p>{{ $schoolCity }}, {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Mengetahui,</p>
            <p>Kepala Sekolah / Kesiswaan</p>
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
