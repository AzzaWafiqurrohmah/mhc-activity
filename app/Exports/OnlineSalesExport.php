<?php

// app/Exports/OnlineSalesReportExport.php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Laporan omset Sales Online per bulan: satu baris per bulan, ditutup satu baris Total.
 * Baris yang diterima: [tahun, nama bulan, jumlah transaksi, omset].
 */
class OnlineSalesReportExport implements FromArray, WithHeadings, WithColumnFormatting, WithStyles, ShouldAutoSize
{
    /** @param array<int, array{0: int, 1: string, 2: int, 3: int}> $rows */
    public function __construct(private array $rows)
    {
    }

    public function array(): array
    {
        if ($this->rows === []) {
            return [];
        }

        return [
            ...$this->rows,
            ['Total', '', array_sum(array_column($this->rows, 2)), array_sum(array_column($this->rows, 3))],
        ];
    }

    public function headings(): array
    {
        return ['Tahun', 'Bulan', 'Jumlah Transaksi', 'Omset (Rp)'];
    }

    public function columnFormats(): array
    {
        return ['C' => '#,##0', 'D' => '#,##0'];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $styles = [1 => ['font' => ['bold' => true]]];

        if ($this->rows !== []) {
            $total = count($this->rows) + 2;   // judul kolom + baris Total
            $styles["A{$total}:D{$total}"] = [
                'font'    => ['bold' => true],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN]],
            ];
        }

        return $styles;
    }
}