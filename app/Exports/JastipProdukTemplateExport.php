<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Template Excel bulk upload produk jastip mitra (case-16, 20 Agustus
 * 2026) — 2 sheet dalam 1 file:
 *  - "Produk" (`JastipProdukSheetExport`) — field produk dasar, sama
 *    seperti template single-sheet lama (case-15).
 *  - "Varian" (`JastipProdukVarianSheetExport`) — grup varian/topping per
 *    produk (baru, case-16), 1 baris = 1 varian.
 *
 * Dikonsumsi bareng `JastipProdukVarianImport` (importer sisi lain,
 * pasangan sheet "Produk"/"Varian" harus SAMA persis nama & urutan kolom
 * dengan yang dibaca importer itu).
 */
class JastipProdukTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new JastipProdukSheetExport,
            new JastipProdukVarianSheetExport,
        ];
    }
}
