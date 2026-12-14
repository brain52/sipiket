<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kedisiplinan - {{ $student->name }}</title>
    <style>
        body { 
            font-family: Arial, Helvetica, sans-serif; 
            font-size: 12px; 
            color: #333;
        }
        .header { 
            text-align: center; 
            margin-bottom: 20px; 
            border-bottom: 2px solid #2c3e50; 
            padding-bottom: 15px; 
        }
        .title { 
            font-size: 18px; 
            font-weight: bold; 
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .subtitle {
            font-size: 14px;
            color: #555;
            margin-top: 5px;
        }
        
        /* Tabel Informasi Siswa */
        .info-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 15px; 
        }
        .info-table td { 
            padding: 6px; 
            border: 1px solid #ddd;
        }
        .info-label {
            width: 20%;
            background-color: #f8f9fa;
            font-weight: bold;
        }

        /* Tabel Ringkasan (Kotak 3 Warna di web) */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            text-align: center;
        }
        .summary-table th {
            border: 1px solid #ddd;
            padding: 10px;
            background-color: #f8f9fa;
        }
        .summary-table td {
            border: 1px solid #ddd;
            padding: 10px;
            font-size: 16px;
            font-weight: bold;
        }

        /* Tabel Riwayat Data */
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 25px; 
        }
        .data-table th, .data-table td { 
            border: 1px solid #bdc3c7; 
            padding: 8px; 
            text-align: left; 
        }
        .data-table th { 
            background-color: #ecf0f1; 
            font-weight: bold;
            color: #2c3e50;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #2c3e50;
            border-left: 4px solid #3498db;
            padding-left: 8px;
        }
        .text-center { text-align: center; }
    </style>
</head>
<body>

    <div class="header">
        <div class="title">LAPORAN KEDISIPLINAN SISWA</div>
        <div class="subtitle">SMK CANDRA NAYA</div>
    </div>

    <!-- 1. IDENTITAS SISWA -->
    <table class="info-table">
        <tr>
            <td class="info-label">Nama Siswa</td>
            <td>{{ $student->name }}</td>
        </tr>
        <tr>
            <td class="info-label">NIS / Kelas</td>
            <td>{{ $student->nis }} / {{ $student->classRoom->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">Jenis Kelamin</td>
            <td>{{ $student->gender == 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
        </tr>
    </table>

    <!-- 2. RINGKASAN KEDISIPLINAN -->
    <table class="summary-table">
        <tr>
            <th>Total Terlambat</th>
            <th>Total Pelanggaran</th>
            <th>Total Tidak Hadir</th>
        </tr>
        <tr>
            <!-- Kita gunakan ->count() untuk memastikan angkanya terhitung dari relasi -->
            <td>{{ $student->latenesses ? $student->latenesses->count() : 0 }} Kali</td>
            <td>{{ $student->violations ? $student->violations->count() : 0 }} Kali</td>
            <td>{{ $student->absences ? $student->absences->count() : 0 }} Hari</td>
        </tr>
    </table>

    <!-- 3. RIWAYAT KETERLAMBATAN -->
    <div class="section-title">A. Riwayat Keterlambatan</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="15%">Tanggal</th>
                <th>Menit Telat</th>
                <th>Alasan</th>
                <th>Petugas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($student->latenesses as $l)
            <tr>
                <td>{{ \Carbon\Carbon::parse($l->date)->format('d/m/Y') }}</td>
                <td>{{ $l->late_minutes }} Menit</td>
                <td>{{ $l->reason ?? '-' }}</td>
                <td>{{ $l->handler->name ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center">Siswa bersih dari catatan keterlambatan.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- 4. RIWAYAT ABSENSI -->
    <div class="section-title">B. Riwayat Absensi (Tidak Hadir)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="15%">Tanggal</th>
                <th width="20%">Status</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($student->absences as $a)
            <tr>
                <td>{{ \Carbon\Carbon::parse($a->date)->format('d/m/Y') }}</td>
                <td>{{ $a->status }}</td>
                <td>{{ $a->notes ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="text-center">Siswa selalu hadir.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- 5. RIWAYAT PELANGGARAN -->
    <div class="section-title">C. Riwayat Pelanggaran</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="15%">Tanggal</th>
                <th>Jenis Pelanggaran</th>
                <th width="10%" class="text-center">Poin</th>
                <th>Petugas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($student->violations as $v)
            <tr>
                <td>{{ \Carbon\Carbon::parse($v->date)->format('d/m/Y') }}</td>
                <td>{{ $v->violation_type }}</td>
                <td class="text-center">+{{ $v->points }}</td>
                <td>{{ $v->handler->name ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center">Siswa bersih dari pelanggaran tata tertib.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- 6. RIWAYAT IZIN KELUAR/PULANG -->
    <div class="section-title">D. Riwayat Izin Keluar & Pulang</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="15%">Tanggal</th>
                <th>Jenis Izin</th>
                <th>Jam Keluar</th>
                <th>Jam Kembali</th>
                <th>Alasan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($student->studentPermits ?? [] as $permit)
            <tr>
                <td>{{ \Carbon\Carbon::parse($permit->created_at)->format('d/m/Y') }}</td>
                <td>
                    @if($permit->type == 'pulang_cepat') Pulang Cepat
                    @elseif($permit->type == 'keluar_sebentar') Keluar Sebentar
                    @else {{ $permit->type }}
                    @endif
                </td>
                <td class="text-center">{{ $permit->leave_time ?? '-' }}</td>
                <td class="text-center">{{ $permit->return_time ?? 'Belum Kembali' }}</td>
                <td>{{ $permit->reason ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center">Tidak ada riwayat izin keluar/pulang.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div style="width: 100%; margin-top: 40px;">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 60%; border: none;"></td>
                <td style="width: 40%; text-align: center; border: none;">
                    <p>Jakarta, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                    <p>Petugas Kedisiplinan / Guru BK,</p>
                    <br><br><br><br>
                    <p style="font-weight: bold; text-decoration: underline;">{{ auth()->user()->name ?? 'Administrator' }}</p>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>