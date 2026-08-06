<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template Excel kosong (+ 1 baris contoh) untuk bulk upload produk jastip
 * mitra. Kolom kategori/satuan diisi bebas teks — dicocokkan by nama saat
 * import (lihat JastipProdukImport), tidak wajib ada di master.
 */
class JastipProdukTemplateExport implements FromArray, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['Kopi Susu Gula Aren', 'Kopi susu kekinian, dingin/panas', 'Minuman', 'Cup', 15000, 50, '', 'ya', '', 'normal', ''],
        ];
    }

    public function headings(): array
    {
        return [
            'nama_produk', 'deskripsi', 'kategori', 'satuan', 'harga', 'stok',
            'warung_asal', 'boleh_kurir_lain', 'harga_promo', 'ongkir_mode', 'ongkir_potongan_persen',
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
        return 'Template Produk';
    }
}
