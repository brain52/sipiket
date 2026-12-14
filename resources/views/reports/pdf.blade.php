<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; line-height: 1.4; }
        .kop-surat { width: 100%; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 15px; }
        .kop-surat td { vertical-align: middle; text-align: center; }
        .kop-surat h2 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .kop-surat p { margin: 2px 0; font-size: 11px; }
        .judul { text-align: center; text-decoration: underline; font-size: 13px; margin: 15px 0; font-weight: bold; text-transform: uppercase; }
        .periode { text-align: center; font-size: 11px; margin-bottom: 20px; }
        
        /* Gaya untuk tabel laporan */
        .table-data { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table-data th, .table-data td { border: 1px solid #000; padding: 6px; text-align: left; }
        .table-data th { background-color: #f2f2f2; text-align: center; vertical-align: middle; }
        .text-center { text-align: center; }
        
        .ttd-container { width: 100%; margin-top: 30px; }
        .ttd-box { float: right; width: 40%; text-align: center; }
        .space { height: 50px; }
    </style>
</head>
<body>

    <table class="kop-surat">
        <tr>
            <td style="width: 15%;">
                <img src="{{ public_path('logo.png') }}" width="70" alt="Logo Sekolah">
            </td>
            <td style="width: 85%;">
                <h2>SISTEM INFORMASI GURU PIKET</h2>
                <h2>SMK CANDRA NAYA</h2>
                <p>Jl. Jemb. Besi II No.26, RT.8/RW.3, Jemb. Besi, Kec. Tambora, DKI Jakarta 11320</p>
            </td>
        </tr>
    </table>

    <div class="judul">LAPORAN REKAPITULASI KEDISIPLINAN DAN KEHADIRAN SISWA</div>
    <div class="periode">
        Periode: {{ \Carbon\Carbon::parse($startDate)->locale('id')->translatedFormat('d F Y') }} 
        s/d 
        {{ \Carbon\Carbon::parse($endDate)->locale('id')->translatedFormat('d F Y') }}
    </div>

    <table class="table-data">
        <thead>
            <tr>
                <th rowspan="2" style="width: 5%;">No</th>
                <th rowspan="2" style="width: 25%;">Nama Siswa</th>
                <th rowspan="2" style="width: 10%;">Kelas</th>
                <th rowspan="2" style="width: 12%;">Total<br>Terlambat</th>
                <th rowspan="2" style="width: 12%;">Total<br>Pelanggaran</th>
                
                <!-- Kolom Absensi Dipecah -->
                <th colspan="3" style="width: 18%;">Keterangan Absen</th>
                
                <th rowspan="2" style="width: 18%;">Total<br>Tidak Hadir</th>
            </tr>
            <tr>
                <th style="width: 6%;">S</th>
                <th style="width: 6%;">I</th>
                <th style="width: 6%;">A</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($students as $s)
                @if($s->latenesses_count > 0 || $s->violations_count > 0 || $s->absences_count > 0)
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td>{{ $s->name }}</td>
                    <td class="text-center">{{ $s->classRoom->name ?? '-' }}</td>
                    <td class="text-center">{{ $s->latenesses_count }} Kali</td>
                    <td class="text-center">{{ $s->violations_count }} Kali</td>
                    
                    <!-- Menampilkan rincian S, I, A -->
                    <td class="text-center">{{ $s->sakit_count ?? 0 }}</td>
                    <td class="text-center">{{ $s->izin_count ?? 0 }}</td>
                    <td class="text-center">{{ $s->alpa_count ?? 0 }}</td>
                    
                    <!-- Total Absen Keseluruhan -->
                    <td class="text-center fw-bold">{{ $s->absences_count }} Hari</td>
                </tr>
                @endif
            @endforeach
            
            @if($no == 1)
                <tr>
                    <td colspan="9" class="text-center">Tidak ada catatan indisipliner atau absensi pada periode ini.</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="ttd-container">
        <div class="ttd-box">
            <p>Jakarta, {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Mengetahui,</p>
            <p>Kepala Sekolah / Kesiswaan</p>
            <div class="space"></div>
            <p>_______________________</p>
        </div>
        <div style="clear: both;"></div>
    </div>

</body>
</html>