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

class DisciplineDetailExport extends DefaultValueBinder implements
    FromArray,
    WithHeadings,
    WithCustomStartCell,
    WithTitle,
    ShouldAutoSize,
    WithStyles,
    WithCustomValueBinder
{
    public function __construct(
        private readonly string $type,
        private readonly Collection $records,
        private readonly string $startDate,
        private readonly string $endDate,
        private readonly string $classLabel = 'Semua Kelas'
    ) {
    }

    public function title(): string
    {
        return match ($this->type) {
            'keterlambatan' => 'Rincian Keterlambatan',
            'pelanggaran' => 'Rincian Pelanggaran',
            default => 'Rincian Ketidakhadiran',
        };
    }

    public function startCell(): string
    {
        return 'A4';
    }

    public function headings(): array
    {
        return match ($this->type) {
            'keterlambatan' => ['No', 'Tanggal', 'NIS', 'Nama Siswa', 'Kelas', 'Jam Datang', 'Alasan Keterlambatan', 'Dicatat Oleh'],
            'pelanggaran' => ['No', 'Tanggal', 'NIS', 'Nama Siswa', 'Kelas', 'Bentuk Pelanggaran & Tindakan', 'Dicatat Oleh'],
            default => ['No', 'Tanggal', 'NIS', 'Nama Siswa', 'Kelas', 'Status', 'Keterangan', 'Dicatat Oleh'],
        };
    }

    private function lastColumnLetter(): string
    {
        return match ($this->type) {
            'pelanggaran' => 'G',
            default => 'H',
        };
    }

    public function array(): array
    {
        $rows = [];
        $no = 1;

        foreach ($this->records as $item) {
            $nis = (string) ($item->student?->nis ?? '-');
            $name = (string) ($item->student?->name ?? '-');
            $kelas = (string) ($item->student?->classRoom?->name ?? '-');
            $handler = (string) ($item->handler?->name ?? '-');

            if ($this->type === 'keterlambatan') {
                $rows[] = [
                    $no++,
                    (string) $item->date,
                    $nis,
                    $name,
                    $kelas,
                    substr((string) $item->time_in, 0, 5) . ' WIB',
                    (string) $item->reason,
                    $handler,
                ];
            } elseif ($this->type === 'pelanggaran') {
                $rows[] = [
                    $no++,
                    (string) $item->date,
                    $nis,
                    $name,
                    $kelas,
                    (string) $item->violation_type,
                    $handler,
                ];
            } else {
                $rows[] = [
                    $no++,
                    (string) $item->date,
                    $nis,
                    $name,
                    $kelas,
                    (string) $item->status,
                    (string) ($item->notes ?? '-'),
                    $handler,
                ];
            }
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
        $headingTitle = match ($this->type) {
            'keterlambatan' => 'LAPORAN RINCIAN KETERLAMBATAN SISWA',
            'pelanggaran' => 'LAPORAN RINCIAN PELANGGARAN TATA TERTIB SISWA',
            default => 'LAPORAN RINCIAN KETIDAKHADIRAN SISWA',
        };

        $endCol = $this->lastColumnLetter();

        $sheet->setCellValueExplicit('A1', $headingTitle, DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A2', "Periode: {$this->startDate} s/d {$this->endDate} | Kelas: {$this->classLabel}", DataType::TYPE_STRING);

        $sheet->mergeCells("A1:{$endCol}1");
        $sheet->mergeCells("A2:{$endCol}2");

        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle("A4:{$endCol}4")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        $lastRow = max(4, 4 + $this->records->count());
        $sheet->getStyle("A4:{$endCol}{$lastRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        if ($lastRow > 4) {
            $sheet->getStyle("A5:C{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E5:E{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }
}
