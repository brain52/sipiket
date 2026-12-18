<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu QR NIS Siswa - {{ $globalAppName ?? 'SI PIKET SMK' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f1f5f9;
            font-family: Arial, Helvetica, sans-serif;
            color: #0f172a;
        }
        .print-toolbar {
            background: #0f172a;
            color: #fff;
            padding: 14px 24px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .sheet-container {
            max-width: 1040px;
            margin: 24px auto;
            padding: 0 16px;
        }
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }
        .qr-card {
            background: #ffffff;
            border: 1.5px dashed #64748b;
            border-radius: 12px;
            overflow: hidden;
            page-break-inside: avoid;
            break-inside: avoid;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        }
        .qr-card-header {
            background: #0f172a;
            color: #ffffff;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 3px solid #2563eb;
        }
        .qr-card-header .school-title {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .qr-card-header .card-tag {
            font-size: 10px;
            background: #2563eb;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 700;
        }
        .qr-card-body {
            padding: 12px 14px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .qr-box {
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 4px;
            background: #fff;
        }
        .student-meta {
            flex: 1;
            min-width: 0;
        }
        .student-name {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
            line-height: 1.25;
        }
        .student-nis {
            font-size: 13px;
            font-weight: 700;
            color: #1d4ed8;
            margin-bottom: 4px;
        }
        .student-class {
            font-size: 11px;
            color: #475569;
            margin-bottom: 6px;
        }
        .scan-hint {
            font-size: 9.5px;
            color: #64748b;
            border-top: 1px solid #f1f5f9;
            padding-top: 4px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
            body {
                background: #fff;
            }
            .no-print {
                display: none !important;
            }
            .sheet-container {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            .cards-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            .qr-card {
                box-shadow: none;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .qr-card-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <!-- TOOLBAR FILTER & CETAK (HILANG SAAT PRINT KERTAS) -->
    <div class="print-toolbar no-print">
        <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-qr-code fs-4 text-info"></i>
                <div>
                    <div class="fw-bold">Cetak Kartu / Stiker QR Code NIS Siswa</div>
                    <div class="small text-white-50">Total siap cetak: {{ $students->count() }} kartu (Dapat dipindai langsung di menu Catat Keterlambatan)</div>
                </div>
            </div>

            <form action="{{ route('students.cards') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2 m-0">
                <select name="class_id" class="form-select form-select-sm" style="width: auto; min-width: 170px;" onchange="this.form.submit()">
                    <option value="semua">-- Semua Kelas --</option>
                    @foreach($classRooms as $c)
                        <option value="{{ $c->id }}" {{ (string) request('class_id') === (string) $c->id ? 'selected' : '' }}>
                            Kelas {{ $c->name }} ({{ $c->major }})
                        </option>
                    @endforeach
                </select>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-success fw-bold px-3">
                    <i class="bi bi-printer-fill me-1"></i> Cetak / Simpan PDF
                </button>
                <a href="{{ route('students.index') }}" class="btn btn-sm btn-outline-light fw-bold px-3">
                    Kembali
                </a>
            </form>
        </div>
    </div>

    <div class="sheet-container">
        @if($students->isEmpty())
            <div class="alert alert-warning text-center py-5 shadow-sm rounded-4">
                <i class="bi bi-exclamation-circle fs-1 d-block mb-2"></i>
                Tidak ada siswa aktif pada filter kelas yang dipilih.
            </div>
        @else
            <div class="cards-grid">
                @foreach($students as $student)
                    <div class="qr-card">
                        <div class="qr-card-header">
                            <span class="school-title">{{ $globalAppName ?? 'SI PIKET SMK' }}</span>
                            <span class="card-tag">KARTU QR PIKET</span>
                        </div>
                        <div class="qr-card-body">
                            <div class="qr-box">
                                {!! \App\Support\QrCodeSvg::render((string) $student->nis, 92, 2) !!}
                            </div>
                            <div class="student-meta">
                                <div class="student-name">{{ $student->name }}</div>
                                <div class="student-nis">NIS: {{ $student->nis }}</div>
                                <div class="student-class">
                                    Kelas: <strong>{{ $student->classRoom?->name ?? '-' }}</strong>
                                    @if($student->classRoom?->major)
                                        &bull; {{ $student->classRoom->major }}
                                    @endif
                                </div>
                                <div class="scan-hint">
                                    Tunjukkan QR Code ini kepada Guru Piket untuk pemindaian cepat.
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</body>
</html>
