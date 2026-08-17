<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template Excel kosong (+ 2 baris contoh) untuk bulk import Kategori Produk
 * bertingkat — admin, Filament (sub-tugas 3.11). Lihat KategoriImport untuk
 * parsing.
 *
 * 2 baris contoh SENGAJA menunjukkan pola induk-dulu-baru-anak (baris kedua
 * mengisi kolom `parent` dengan nama baris pertama) — supaya template itu
 * sendiri mendemonstrasikan aturan urutan baris, bukan cuma disebut di teks.
 */
class KategoriTemplateExport implements FromArray, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['Sembako', '', 'sembako', 'heroicon-o-shopping-bag', 10],
            ['Beras & Tepung', 'Sembako', '', '', 20],
        ];
    }

    public function headings(): array
    {
        return ['nama', 'parent', 'slug', 'icon', 'urutan'];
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
        return 'Template Kategori Produk';
    }
}
