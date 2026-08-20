<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet 2 "Varian" — bagian dari `JastipProdukTemplateExport` (case-16,
 * 20 Agustus 2026, multi-sheet). 1 baris = 1 VARIAN (bukan 1 produk) —
 * lihat `JastipProdukVarianSheetImport` untuk aturan pencocokan/upsert.
 *
 * Contoh 4 baris = 1 produk (harus sama persis "nama" di sheet "Produk",
 * case-insensitive), 2 grup: "Ukuran" (ganti harga, wajib pilih 1) dan
 * "Topping" (tambahan harga, opsional maks 3).
 */
class JastipProdukVarianSheetExport implements FromArray, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['Kopi Susu Gula Aren', 'Ukuran', 'ya', 1, 'ganti', 'Small', 0, ''],
            ['Kopi Susu Gula Aren', 'Ukuran', 'ya', 1, 'ganti', 'Large', 3000, ''],
            ['Kopi Susu Gula Aren', 'Topping', 'tidak', 3, 'tambahan', 'Boba', 3000, ''],
            ['Kopi Susu Gula Aren', 'Topping', 'tidak', 3, 'tambahan', 'Keju', 3000, ''],
        ];
    }

    public function headings(): array
    {
        return [
            'nama_produk', 'grup_nama', 'grup_wajib', 'grup_maks_pilih', 'grup_tipe_harga',
            'varian_nama', 'varian_harga', 'subopsi',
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
        return 'Varian';
    }
}
