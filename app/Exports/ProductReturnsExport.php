<?php

// app/Exports/ProductReturnsExport.php
namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductReturnsExport extends DefaultValueBinder implements
    FromQuery, WithHeadings, WithMapping, WithColumnFormatting, WithCustomValueBinder, ShouldAutoSize, WithStyles
{
    /** Serial number dan barcode: selalu teks supaya angka nol di depan tidak hilang. */
    private const TEXT_COLUMNS = ['B', 'C'];

    public function __construct(private Builder $query)
    {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return ['Tanggal', 'Serial Number', 'Barcode', 'Nama Barang', 'Total Harga', 'Keterangan', 'Alasan Lainnya', 'Diinput oleh'];
    }

    public function map($return): array
    {
        return [
            ExcelDate::dateTimeToExcel($return->returned_on),
            $return->serial_number,
            $return->product_barcode,
            $return->product_name,
            $return->total_price,
            $return->reason,
            $return->reason_other,
            $return->created_by_name,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'E' => '#,##0',
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function bindValue(Cell $cell, $value = null): bool
    {
        if (in_array($cell->getColumn(), self::TEXT_COLUMNS, true) && $value !== null && $value !== '') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}