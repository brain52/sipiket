<?php

namespace App\Exports;

use App\Models\ClassRoom;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $classes = ClassRoom::orderByRaw("CASE level WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('name', 'asc')
            ->get(['name', 'level', 'major']);

        $sampleClass = $classes->first()?->name ?? 'XA';

        return [
            new class($sampleClass) extends DefaultValueBinder implements
                FromArray,
                WithHeadings,
                WithTitle,
                ShouldAutoSize,
                WithStyles,
                WithColumnFormatting,
                WithCustomValueBinder
            {
                public function __construct(private readonly string $sampleClass)
                {
                }

                public function title(): string
                {
                    return 'Data Siswa';
                }

                public function headings(): array
                {
                    return ['nis', 'nama', 'nama_kelas', 'gender', 'no_hp_ortu'];
                }

                public function array(): array
                {
                    return [
                        ['CONTOH001', 'CONTOH NAMA SISWA (TIMPA ATAU HAPUS BARIS INI)', $this->sampleClass, 'L', '081234567890'],
                    ];
                }

                public function bindValue(Cell $cell, $value): bool
                {
                    if (is_string($value)) {
                        $cell->setValueExplicit($value, DataType::TYPE_STRING);
                        return true;
                    }

                    return parent::bindValue($cell, $value);
                }

                public function columnFormats(): array
                {
                    return [
                        'A' => NumberFormat::FORMAT_TEXT,
                        'E' => NumberFormat::FORMAT_TEXT,
                    ];
                }

                public function styles(Worksheet $sheet): array
                {
                    $sheet->getStyle('A1:E1')->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    ]);

                    $sheet->getStyle('A2:E2')->applyFromArray([
                        'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    ]);

                    $sheet->getStyle('A1:E2')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                    $sheet->getRowDimension(1)->setRowHeight(24);

                    return [];
                }
            },

            new class($classes) extends DefaultValueBinder implements
                FromArray,
                WithHeadings,
                WithTitle,
                ShouldAutoSize,
                WithStyles,
                WithCustomValueBinder
            {
                public function __construct(private readonly mixed $classes)
                {
                }

                public function title(): string
                {
                    return 'Panduan & Daftar Kelas';
                }

                public function headings(): array
                {
                    return ['Nama Kelas Valid', 'Tingkat', 'Jurusan', 'Petunjuk Pengisian'];
                }

                public function array(): array
                {
                    $guides = [
                        '1. Isi data siswa hanya pada Sheet pertama ("Data Siswa") mulai baris ke-2.',
                        '2. Kolom "nis": Nomor Induk Siswa unik (maksimal 20 karakter, angka 0 di depan aman).',
                        '3. Kolom "nama": Nama lengkap siswa (maksimal 255 karakter).',
                        '4. Kolom "nama_kelas": Salin persis salah satu Nama Kelas Valid di kolom kiri.',
                        '5. Kolom "gender": Isi huruf "L" (Laki-laki) atau "P" (Perempuan).',
                        '6. Kolom "no_hp_ortu": Opsional, nomor WhatsApp orang tua/wali (misal 081234567890).',
                    ];

                    $rows = [];
                    $max = max($this->classes->count(), count($guides));

                    for ($i = 0; $i < $max; $i++) {
                        $c = $this->classes[$i] ?? null;
                        $rows[] = [
                            $c?->name ?? '',
                            $c?->level ?? '',
                            $c?->major ?? '',
                            $guides[$i] ?? '',
                        ];
                    }

                    return $rows;
                }

                public function bindValue(Cell $cell, $value): bool
                {
                    if (is_string($value)) {
                        $cell->setValueExplicit($value, DataType::TYPE_STRING);
                        return true;
                    }

                    return parent::bindValue($cell, $value);
                }

                public function styles(Worksheet $sheet): array
                {
                    $sheet->getStyle('A1:D1')->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
                    ]);
                    $sheet->getRowDimension(1)->setRowHeight(24);

                    return [];
                }
            },
        ];
    }
}
