<?php

namespace App\Imports;

use App\Models\JastipProduk;
use App\Models\JastipToko;
use App\Services\VarianGroupSyncService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Sheet 2 "Varian" — 1 baris = 1 VARIAN (bukan 1 produk), bagian dari
 * `JastipProdukVarianImport` (case-16, 20 Agustus 2026, multi-sheet).
 * Diproses SETELAH sheet "Produk" (`JastipProdukImport`) — produk baru yang
 * dibuat sheet itu ditampung di `$produkBaruMap`, dipakai duluan sebelum
 * fallback query DB (produk lama, upload ulang cuma untuk nambah varian).
 *
 * Kelompokkan baris per (produk, grup_nama) jadi 1 grup varian, upsert
 * lewat `VarianGroupSyncService` (extract dari
 * `ProdukApiController::upsertVarianGroups()`, lihat class itu — SENGAJA
 * dipakai ulang, bukan diimplementasi lagi di sini, supaya tidak ada
 * implementasi ketiga yang independen, akar masalah bug 3.13 harga varian
 * minus).
 *
 * Grup dicocokkan by NAMA (bukan id — Excel tidak punya konsep id): grup
 * existing dengan nama sama (case-insensitive) DITIMPA (varian lama di grup
 * itu dihapus, diganti persis isi baris baru); grup lain milik produk yang
 * sama yang TIDAK disebut di sheet ini TIDAK diubah
 * (`$deleteUnlistedGroups=false` ke service).
 */
class JastipProdukVarianSheetImport implements ToCollection, WithHeadingRow
{
    /** @var array<int, string> nomor baris (Excel, sudah +header) => pesan error */
    public array $errors = [];

    public function __construct(
        private readonly JastipToko $toko,
        private readonly Collection $produkBaruMap,
        private readonly VarianGroupSyncService $syncService,
    ) {
    }

    public function collection(Collection $rows): void
    {
        /** @var array<int, array<string, mixed>> $perProduk produk_id => [grup_nama_lower => groupData] */
        $perProduk = [];

        foreach ($rows as $i => $row) {
            $baris = $i + 2; // +1 heading row, +1 index 0-based → nomor baris asli di Excel

            $namaProduk = trim((string) ($row['nama_produk'] ?? ''));
            $grupNama = trim((string) ($row['grup_nama'] ?? ''));
            $varianNama = trim((string) ($row['varian_nama'] ?? ''));
            $varianHargaMentah = $row['varian_harga'] ?? null;

            if ($namaProduk === '' || $grupNama === '' || $varianNama === '') {
                $this->errors[$baris] = 'nama_produk, grup_nama, dan varian_nama wajib diisi.';

                continue;
            }

            $produkId = $this->resolveProdukId($namaProduk);
            if ($produkId === null) {
                $this->errors[$baris] = "Produk '{$namaProduk}' tidak ditemukan di toko ini.";

                continue;
            }

            $varianHarga = $this->sanitizeNumeric($varianHargaMentah);
            if (! is_numeric($varianHarga) || (float) $varianHarga < 0) {
                $this->errors[$baris] = "Harga varian tidak valid: '{$varianHargaMentah}'.";

                continue;
            }

            $grupKey = mb_strtolower($grupNama);

            if (! isset($perProduk[$produkId][$grupKey])) {
                // grup_tipe_harga & grup_wajib/grup_maks_pilih diambil dari
                // baris PERTAMA yang ketemu untuk grup ini — baris lain
                // dengan grup_nama sama diabaikan diam-diam (disepakati:
                // silent-skip, bukan gagalkan import).
                $grupTipeHarga = mb_strtolower(trim((string) ($row['grup_tipe_harga'] ?? '')));
                $maksPilihMentah = $this->sanitizeNumeric($row['grup_maks_pilih'] ?? 1);

                $perProduk[$produkId][$grupKey] = [
                    'nama'       => $grupNama,
                    'wajib'      => $this->parseBool($row['grup_wajib'] ?? null),
                    'maks_pilih' => max(1, (int) (is_numeric($maksPilihMentah) ? $maksPilihMentah : 1)),
                    'tipe_harga' => in_array($grupTipeHarga, ['ganti', 'tambahan'], true) ? $grupTipeHarga : 'tambahan',
                    'varians'    => [],
                ];
            }

            $subopsiRaw = trim((string) ($row['subopsi'] ?? ''));
            $subopsi = $subopsiRaw === ''
                ? []
                : array_values(array_filter(array_map('trim', explode(',', $subopsiRaw))));

            $perProduk[$produkId][$grupKey]['varians'][] = [
                'nama'    => $varianNama,
                'harga'   => (float) $varianHarga,
                'subopsi' => $subopsi,
            ];
        }

        foreach ($perProduk as $produkId => $grupsByKey) {
            $produk = JastipProduk::find($produkId);
            if ($produk === null) {
                continue;
            }

            // Resolve id grup existing by NAMA (case-insensitive) — supaya
            // grup yang sudah ada DITIMPA, bukan duplikat baru.
            $existingGroups = $produk->varianGroups()->get()
                ->keyBy(fn ($g) => mb_strtolower(trim($g->nama)));

            $groupsInput = [];
            foreach ($grupsByKey as $grupKey => $groupData) {
                $existing = $existingGroups->get($grupKey);
                if ($existing) {
                    $groupData['id'] = $existing->id;
                }
                $groupsInput[] = $groupData;
            }

            $this->syncService->sync($produk, $groupsInput, null, deleteUnlistedGroups: false);
        }
    }

    private function resolveProdukId(string $namaProduk): ?int
    {
        $key = mb_strtolower($namaProduk);

        if ($this->produkBaruMap->has($key)) {
            return $this->produkBaruMap->get($key);
        }

        return JastipProduk::where('toko_id', $this->toko->id)
            ->whereRaw('LOWER(nama) = ?', [$key])
            ->value('id');
    }

    /**
     * Sama persis JastipProdukImport::sanitizeNumeric() — format currency
     * ID (titik ribuan, koma desimal) → angka standar.
     */
    private function sanitizeNumeric(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim(str_ireplace(['rp', ' '], '', $value));

        if ($value === '') {
            return $value;
        }

        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);

        return $value;
    }

    /** Sama persis JastipProdukImport::parseBool() (default selalu false di sini — grup_wajib). */
    private function parseBool(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        $value = mb_strtolower(trim((string) $value));

        return in_array($value, ['ya', 'true', '1', 'yes'], true);
    }
}
