<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeacherAttendanceExport extends DefaultValueBinder implements
    FromArray,
    WithHeadings,
    WithCustomStartCell,
    WithTitle,
    ShouldAutoSize,
    WithStyles,
    WithCustomValueBinder
{
    public function __construct(
        private readonly Collection $records,
        private readonly string $startDate,
        private readonly string $endDate,
        private readonly string $filterLabel = 'Semua Guru & Staf'
    ) {
    }

    public function title(): string
    {
        return 'Rekap Presensi Guru';
    }

    public function startCell(): string
    {
        return 'A4';
    }

    public function headings(): array
    {
        return ['No', 'Tanggal', 'Nama Guru / Staf', 'Peran', 'Jam Masuk', 'Jam Pulang', 'Status', 'Keterangan / Alasan'];
    }

    public function array(): array
    {
        $rows = [];
        $no = 1;

        foreach ($this->records as $item) {
            $statusLabel = match ($item->status) {
                'terlambat' => 'Terlambat',
                'izin' => 'Izin / Dinas',
                'sakit' => 'Sakit',
                default => 'Hadir Tepat Waktu',
            };

            $rows[] = [
                $no++,
                (string) $item->date,
                (string) ($item->user?->name ?? 'User Terhapus'),
                strtoupper((string) ($item->user?->role ?? '-')),
                $item->clock_in ? substr((string) $item->clock_in, 0, 5) . ' WIB' : '-',
                $item->clock_out ? substr((string) $item->clock_out, 0, 5) . ' WIB' : '-',
                $statusLabel,
                (string) ($item->lateness_reason ?: '-'),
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

        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->setCellValueExplicit('A1', 'LAPORAN REKAPITULASI PRESENSI KEHADIRAN GURU & STAF', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A2', "Periode: {$this->startDate} s/d {$this->endDate} | Filter: {$this->filterLabel}", DataType::TYPE_STRING);

        $sheet->mergeCells('A1:H1');
        $sheet->mergeCells('A2:H2');

        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A4:H4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        $lastRow = max(4, 4 + $this->records->count());
        $sheet->getStyle("A4:H{$lastRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        if ($lastRow > 4) {
            $sheet->getStyle("A5:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D5:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }
}
