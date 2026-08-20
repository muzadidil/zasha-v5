<?php

namespace App\Imports;

use App\Models\JastipToko;
use App\Services\VarianGroupSyncService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Import multi-sheet produk jastip + varian (case-16, 20 Agustus 2026).
 * Sheet "Produk" (`JastipProdukImport`, reused apa adanya) diproses duluan;
 * sheet "Varian" (`JastipProdukVarianSheetImport`) diproses berikutnya,
 * pakai produk yang baru dibuat sheet "Produk" TANPA re-query
 * (`JastipProdukImport::$produkIdMap`, mutable in-place — dibagi ke sheet
 * "Varian" lewat referensi objek Collection yang sama).
 *
 * Urutan proses sheet mengikuti urutan array di `sheets()` (dikunci by
 * NAMA sheet 'Produk'/'Varian', bukan urutan fisik di file) — lihat
 * `Maatwebsite\Excel\Reader::buildSheetImports()`.
 */
class JastipProdukVarianImport implements WithMultipleSheets
{
    public readonly JastipProdukImport $produkImport;

    public readonly JastipProdukVarianSheetImport $varianImport;

    public function __construct(JastipToko $toko, VarianGroupSyncService $syncService)
    {
        $this->produkImport = new JastipProdukImport($toko);
        $this->varianImport = new JastipProdukVarianSheetImport($toko, $this->produkImport->produkIdMap, $syncService);
    }

    public function sheets(): array
    {
        return [
            'Produk' => $this->produkImport,
            'Varian' => $this->varianImport,
        ];
    }

    /** Total produk baru berhasil dibuat (sheet "Produk"). */
    public function jumlahProdukBerhasil(): int
    {
        return $this->produkImport->jumlahBerhasil;
    }

    /**
     * @return array<string, string> label baris (termasuk nama sheet, sudah
     *   siap tampil langsung — lihat pemakaian di resources/views/mitra/produk/import.blade.php,
     *   yang cuma render "Baris {label}: {pesan}") → pesan error, gabungan kedua sheet.
     */
    public function errors(): array
    {
        $errors = [];
        foreach ($this->produkImport->errors as $baris => $pesan) {
            $errors["Produk {$baris}"] = $pesan;
        }
        foreach ($this->varianImport->errors as $baris => $pesan) {
            $errors["Varian {$baris}"] = $pesan;
        }

        return $errors;
    }
}
