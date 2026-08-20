<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet 1 "Produk" — bagian dari `JastipProdukTemplateExport` (case-16,
 * multi-sheet). Kolom & isi SAMA PERSIS template produk single-sheet lama
 * (case-15) — cuma dipindah ke class terpisah supaya bisa dipakai sebagai
 * satu sheet dari `WithMultipleSheets`.
 */
class JastipProdukSheetExport implements FromArray, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['Kopi Susu Gula Aren', '', 'Minuman', 'Minuman', 'Cup', '', '', 15000, 50, '', 'ya', '', 'normal', '', 'Kopi susu kekinian, dingin/panas'],
        ];
    }

    public function headings(): array
    {
        return [
            'nama', 'barcode', 'merek', 'kategori', 'satuan', 'berat', 'isi_per_satuan',
            'harga', 'stok', 'warung_asal', 'boleh_kurir_lain', 'harga_promo',
            'ongkir_mode', 'ongkir_potongan_persen', 'deskripsi',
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
        return 'Produk';
    }
}
