<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template Excel kosong (+ 1 baris contoh) untuk bulk import Produk
 * Master — admin, Filament (sub-tugas 3.6). Kolom merek/kategori/satuan
 * diisi bebas teks, dicocokkan by nama saat import (lihat
 * ProdukMasterImport) — merek HARUS sudah approved dulu (import Merek
 * terlebih dahulu kalau belum ada).
 */
class ProdukMasterTemplateExport implements FromArray, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['Sabun Giv 100gr', '8991234567890', 'Wings', 'Sembako', 'Pcs', 100, 24, 12000, 'Sabun batang wangi 100 gram'],
        ];
    }

    public function headings(): array
    {
        return [
            'nama', 'barcode', 'merek', 'kategori', 'satuan', 'berat', 'isi_per_satuan', 'harga_referensi', 'deskripsi',
        ];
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
        return 'Template Produk Master';
    }
}
