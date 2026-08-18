<?php

namespace App\Imports;

use App\Models\Merek;
use App\Models\ProdukKategori;
use App\Models\ProdukMaster;
use App\Models\ProdukMasterBarcode;
use App\Models\SatuanProduk;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import bulk Produk Master dari Excel — admin upload banyak master
 * sekaligus lewat Filament (sub-tugas 3.6, case-3-detail-produk.md).
 * Pola sama dengan JastipProdukImport: kolektif, baris valid tetap
 * disimpan, baris invalid dicatat di $errors.
 *
 * Konteksnya admin (bukan per-toko seperti JastipProdukImport), jadi
 * constructor tidak butuh $toko — tapi tetap butuh peta lookup
 * merek/kategori/satuan by nama (case-insensitive), disiapkan sekali di
 * constructor supaya tidak query berulang per baris.
 *
 * Merek yang dipetakan HANYA yang approved() — merek pending/rejected
 * TIDAK boleh ke-link ke master baru lewat bulk import (konsisten
 * dengan aturan filter approved di 3.4/3.5).
 *
 * Foto TIDAK didukung lewat bulk import (spreadsheet tidak bisa bawa
 * file gambar per baris) — keterbatasan disengaja, admin tambah foto
 * belakangan lewat edit satu-satu.
 */
class ProdukMasterImport implements ToCollection, WithHeadingRow
{
    use Importable;

    /** @var array<int, string> nomor baris Excel => pesan error */
    public array $errors = [];

    /**
     * @var array<int, string> nomor baris Excel => pesan peringatan LUNAK
     * (sub-tugas 3.12) — baris TETAP disimpan (bukan skip), cuma ditandai
     * untuk dicek manual admin. Terpisah dari $errors supaya laporan akhir
     * tidak menganggap baris ini gagal/ditolak.
     */
    public array $warnings = [];

    public int $jumlahBerhasil = 0;

    private Collection $merekMap;

    private Collection $kategoriMap;

    private Collection $satuanMap;

    public function __construct()
    {
        $this->merekMap = Merek::query()->approved()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);

        $this->kategoriMap = ProdukKategori::query()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);

        $this->satuanMap = SatuanProduk::query()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $i => $row) {
            $baris = $i + 2; // +1 heading row, +1 index 0-based

            $nama = trim((string) ($row['nama'] ?? ''));

            if ($nama === '') {
                $this->errors[$baris] = 'Nama produk kosong.';

                continue;
            }

            $barcode = trim((string) ($row['barcode'] ?? ''));
            if ($barcode !== '' && ProdukMasterBarcode::query()->where('barcode', $barcode)->exists()) {
                // Barcode duplikat = kemungkinan besar produk yang SAMA
                // sudah ada — skip BARIS ITU (bukan cuma kosongkan
                // barcode-nya), beda perlakuan dari lookup merek/kategori/
                // satuan di bawah yang boleh NULL kalau tidak ketemu.
                $this->errors[$baris] = "Barcode \"{$barcode}\" sudah dipakai master lain.";

                continue;
            }

            // Sub-tugas 3.12 — lapis 1: exact match nama (case-insensitive)
            // → SKIP, hard. Barcode SERING kosong (sayur curah, gorengan,
            // produk rumahan) jadi cek barcode di atas TIDAK cukup untuk
            // menangkap duplikat nyata; ini gap yang sebelumnya sama sekali
            // tidak ada untuk ProdukMaster (beda dari MerekImport yang
            // sudah punya exact-match sejak 3.6).
            $sudahAdaExact = ProdukMaster::query()
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
                ->exists();
            if ($sudahAdaExact) {
                $this->errors[$baris] = "Produk master \"{$nama}\" sudah ada.";

                continue;
            }

            // Sub-tugas 3.12 — lapis 2: mirip tapi tidak identik → PERINGATAN
            // LUNAK, baris TETAP disimpan. Reuse threshold/mekanisme yang
            // sama dengan ProdukMasterResource::cariNamaMirip() (Filament
            // admin) & ProdukMasterWebController::namaMirip() (web seller,
            // 3.7) — min 3 karakter, LIKE %nama%, limit 5 — supaya "mirip"
            // konsisten di semua jalur (form manual admin, form manual
            // seller, DAN bulk Excel).
            if (mb_strlen($nama) >= 3) {
                $mirip = ProdukMaster::query()
                    ->where('nama', 'like', '%' . $nama . '%')
                    ->limit(5)
                    ->pluck('nama');
                if ($mirip->isNotEmpty()) {
                    $this->warnings[$baris] = "\"{$nama}\" mirip data existing: " . $mirip->implode(', ') . '.';
                }
            }

            $merekNama = trim((string) ($row['merek'] ?? ''));
            $merekId = $merekNama !== ''
                ? $this->merekMap->get(mb_strtolower($merekNama))
                : null;

            $kategoriNama = trim((string) ($row['kategori'] ?? ''));
            $kategoriId = $kategoriNama !== ''
                ? $this->kategoriMap->get(mb_strtolower($kategoriNama))
                : null;

            $satuanNama = trim((string) ($row['satuan'] ?? ''));
            $satuanId = $satuanNama !== ''
                ? $this->satuanMap->get(mb_strtolower($satuanNama))
                : null;

            $berat = $this->sanitizeNumeric($row['berat'] ?? null);
            $isiPerSatuan = $this->sanitizeNumeric($row['isi_per_satuan'] ?? null);
            $hargaReferensi = $this->sanitizeNumeric($row['harga_referensi'] ?? null);

            $master = ProdukMaster::create([
                'nama'                  => $nama,
                'merek_id'              => $merekId,
                'produk_kategori_id'    => $kategoriId,
                'satuan_produk_id'      => $satuanId,
                'berat'                 => is_numeric($berat) ? (float) $berat : null,
                'isi_per_satuan'        => is_numeric($isiPerSatuan) ? (int) $isiPerSatuan : null,
                'harga_referensi'       => is_numeric($hargaReferensi) ? (int) $hargaReferensi : null,
                'deskripsi'             => trim((string) ($row['deskripsi'] ?? '')) ?: null,
                'is_active'             => true,
                'status'                => ProdukMaster::STATUS_APPROVED,
                'submitted_by_zasha_id' => null,
            ]);

            if ($barcode !== '') {
                $master->barcodes()->create(['barcode' => $barcode]);
            }

            $this->jumlahBerhasil++;
        }
    }

    /**
     * Bersihkan input angka dari format currency/ribuan Indonesia. Sama
     * persis JastipProdukImport::sanitizeNumeric() — titik = ribuan
     * (dibuang), koma = desimal (jadi titik).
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
}
