<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template Excel kosong (+ 1 baris contoh) untuk bulk import Merek —
 * admin, Filament (sub-tugas 3.6). Lihat MerekImport untuk parsing.
 */
class MerekTemplateExport implements FromArray, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['Wings'],
        ];
    }

    public function headings(): array
    {
        return ['nama'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2F65']],
            ],
        ];
    }

    public function title(): string
    {
        return 'Template Merek';
    }
}
