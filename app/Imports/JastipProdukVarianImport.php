<?php

namespace App\Imports;

use App\Models\JastipToko;
use App\Services\VarianGroupSyncService;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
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
class JastipProdukVarianImport implements WithMultipleSheets, SkipsUnknownSheets
{
    public readonly JastipProdukImport $produkImport;

    public readonly JastipProdukVarianSheetImport $varianImport;

    /**
     * Nama sheet yang DIMINTA importer tapi TIDAK ADA di file yang diupload.
     *
     * ⚠️ `SkipsUnknownSheets` WAJIB ada di kelas ini. Tanpa itu,
     * maatwebsite/excel melempar `SheetNotFoundException` begitu file tidak
     * punya sheet bernama 'Produk'/'Varian' — dan itu jadi HTTP 500 mentah
     * di layar seller (dilaporkan user 22 Agustus 2026). Kasus paling
     * sering: seller memakai template LAMA (single-sheet, sebelum case-16)
     * atau file Excel buatan sendiri yang sheet-nya masih bernama "Sheet1".
     *
     * Sekarang sheet yang tidak ketemu cukup dicatat di sini, lalu
     * ProdukController::importStore() menerjemahkannya jadi pesan yang bisa
     * dimengerti ("download ulang template"), bukan 500.
     */
    public array $sheetTidakDitemukan = [];

    // Tanda tangan SENGAJA dibiarkan tanpa type-hint & tanpa return type,
    // persis seperti deklarasi interface SkipsUnknownSheets di
    // maatwebsite/excel 3.1 — menghindari risiko fatal "incompatible
    // signature" di server (PHP CLI tidak tersedia di mesin dev untuk
    // memverifikasi lebih dulu).
    public function onUnknownSheet($sheetName)
    {
        $this->sheetTidakDitemukan[] = (string) $sheetName;
    }

    /** Sheet WAJIB 'Produk' tidak ada di file → file salah/template lama. */
    public function sheetProdukHilang(): bool
    {
        return in_array('Produk', $this->sheetTidakDitemukan, true);
    }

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
