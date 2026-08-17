<?php

namespace App\Imports;

use App\Models\ProdukKategori;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import bulk Kategori Produk dari Excel — admin upload struktur kategori
 * berlapis sekaligus lewat Filament (sub-tugas 3.11, case-3-detail-produk.md).
 * Pola dasar sama dengan MerekImport/ProdukMasterImport (3.6): ToCollection +
 * WithHeadingRow, kolektif (baris invalid dicatat di $errors, bukan fail-all).
 *
 * BEDA dari MerekImport/ProdukMasterImport (baca case sebelum ubah logic ini):
 *
 * 1. Hierarki berlapis DALAM SATU FILE — parentMap dibangun dari DB lalu
 *    DI-UPDATE tiap baris sukses, supaya baris berikutnya bisa mereferensikan
 *    kategori yang BARU SAJA dibuat sebagai parent-nya. Urutan baris di Excel
 *    WAJIB induk dulu, baru anak.
 * 2. `parent` diisi tapi tidak ketemu → SKIP baris (bukan fallback NULL) —
 *    fallback NULL diam-diam akan membuat kategori itu jadi root palsu,
 *    merusak struktur hierarki yang justru jadi tujuan fitur ini.
 * 3. Deteksi duplikat pakai SLUG (unik global di DB), BUKAN nama — kategori
 *    memang boleh punya nama sama asal induknya beda (mis. "Aksesoris" di
 *    bawah "HP" vs di bawah "Motor").
 */
class KategoriImport implements ToCollection, WithHeadingRow
{
    use Importable;

    /** @var array<int, string> nomor baris Excel => pesan error */
    public array $errors = [];

    public int $jumlahBerhasil = 0;

    /** nama kategori (lower-case) => id — di-update tiap baris sukses */
    private Collection $parentMap;

    /** slug (lower-case) => true — di-update tiap baris sukses */
    private Collection $slugSet;

    public function __construct()
    {
        $this->parentMap = ProdukKategori::query()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);

        $this->slugSet = ProdukKategori::query()->pluck('slug')
            ->mapWithKeys(fn ($slug) => [mb_strtolower($slug) => true]);
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $i => $row) {
            $baris = $i + 2; // +1 heading row, +1 index 0-based

            $nama = trim((string) ($row['nama'] ?? ''));

            if ($nama === '') {
                $this->errors[$baris] = 'Nama kategori kosong.';

                continue;
            }

            $parentNama = trim((string) ($row['parent'] ?? ''));
            $parentId = null;

            if ($parentNama !== '') {
                $parentId = $this->parentMap->get(mb_strtolower($parentNama));

                if ($parentId === null) {
                    $this->errors[$baris] = "Kategori induk \"{$parentNama}\" tidak ditemukan (cek ejaan, atau pastikan induknya ada di baris SEBELUM baris ini).";

                    continue;
                }
            }

            $slugMentah = trim((string) ($row['slug'] ?? ''));
            $slug = Str::slug($slugMentah !== '' ? $slugMentah : $nama, '_');

            if ($this->slugSet->has(mb_strtolower($slug))) {
                $this->errors[$baris] = "Slug \"{$slug}\" sudah dipakai — isi kolom slug manual kalau ini memang kategori berbeda.";

                continue;
            }

            $icon = trim((string) ($row['icon'] ?? '')) ?: null;

            $urutanMentah = $row['urutan'] ?? null;
            $urutan = is_numeric($urutanMentah) ? (int) $urutanMentah : 100;

            $kategori = ProdukKategori::create([
                'parent_id' => $parentId,
                'slug'      => $slug,
                'nama'      => $nama,
                'icon'      => $icon,
                'is_active' => true,
                'urutan'    => $urutan,
            ]);

            // Supaya baris berikutnya di file yang sama bisa reference
            // kategori yang baru dibuat ini sebagai parent (hierarki
            // berlapis dalam satu file, lihat docblock kelas poin 1).
            $this->parentMap->put(mb_strtolower($nama), $kategori->id);
            $this->slugSet->put(mb_strtolower($slug), true);

            $this->jumlahBerhasil++;
        }
    }
}
