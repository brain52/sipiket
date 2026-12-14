<!DOCTYPE html>
<html>
<head>
    <title>Laporan Absensi Siswa</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 6px 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <div class="header">
        <h2>LAPORAN KETIDAKHADIRAN SISWA</h2>
        <p>Periode: {{ \Carbon\Carbon::parse($start_date)->format('d/m/Y') }} s.d {{ \Carbon\Carbon::parse($end_date)->format('d/m/Y') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>Status</th>
                <th>Keterangan</th>
                <th>Petugas Piket</th>
            </tr>
        </thead>
        <tbody>
            @foreach($absences as $index => $a)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ \Carbon\Carbon::parse($a->date)->format('d-m-Y') }}</td>
                <td>{{ $a->student->name }}</td>
                <td>{{ $a->student->classRoom?->name ?? '-' }}</td>
                <td>{{ $a->status }}</td>
                <td>{{ $a->notes ?? '-' }}</td>
                <td>{{ $a->handler->name ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>