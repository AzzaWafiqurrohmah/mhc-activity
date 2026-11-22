<?php

// app/Exports/ServiceJobsExport.php
namespace App\Exports;

use Carbon\CarbonInterface;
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

class ServiceJobsExport extends DefaultValueBinder implements
    FromQuery, WithHeadings, WithMapping, WithColumnFormatting, WithCustomValueBinder, ShouldAutoSize, WithStyles
{
    /** No struk, no member, dan barcode: selalu teks. */
    private const TEXT_COLUMNS = ['B', 'C', 'D'];

    public function __construct(private Builder $query)
    {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return ['Tanggal', 'No Struk', 'No Member', 'Barcode', 'Nama Barang', 'Divisi',
                'Jam Mulai', 'Jam Selesai', 'Durasi (menit)', 'Diinput oleh'];
    }

    public function map($job): array
    {
        return [
            ExcelDate::dateTimeToExcel($job->started_at->copy()->startOfDay()),
            $job->receipt_no,
            $job->member_no,
            $job->product_barcode,
            $job->product_name,
            $job->division_name,
            $this->timeOfDay($job->started_at),
            $job->finished_at ? $this->timeOfDay($job->finished_at) : null,
            $job->duration_seconds === null ? null : round($job->duration_seconds / 60, 2),
            $job->created_by_name,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'D' => NumberFormat::FORMAT_TEXT,
            'G' => 'hh:mm',
            'H' => 'hh:mm',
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

    /** Jam saja, sebagai pecahan hari (format Excel untuk waktu). */
    private function timeOfDay(CarbonInterface $at): float
    {
        return ($at->hour * 3600 + $at->minute * 60 + $at->second) / 86400;
    }
}