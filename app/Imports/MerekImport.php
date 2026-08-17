<?php

namespace App\Imports;

use App\Models\Merek;
use App\Models\ProdukKategori;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import bulk Merek dari Excel — admin upload banyak merek sekaligus lewat
 * Filament (sub-tugas 3.6, case-3-detail-produk.md). Pola sama dengan
 * JastipProdukImport: kolektif, bukan fail-all — baris valid tetap
 * disimpan, baris invalid dicatat di $errors (nomor baris + alasan).
 *
 * Merek yang diimpor admin OTOMATIS approved (submitted_by_zasha_id null)
 * — beda dari alur usul seller (3.4) yang masuk status pending.
 *
 * Kolom `kategori` (opsional, boleh multi dipisah koma) — assign pivot
 * `kategori_merek` langsung saat import, supaya admin tidak perlu buka
 * satu-satu di MerekResource::form() sesudahnya (dulu ini sengaja
 * TIDAK didukung di 3.6/3.9, dibuka lagi atas permintaan eksplisit user
 * 17 Agustus 2026 — lihat case-3-detail-produk.md). Nama kategori tidak
 * ketemu di DB → SOFT warning (merek tetap dibuat), bukan error/skip,
 * sama filosofi dengan cek "mirip" (3.12).
 */
class MerekImport implements ToCollection, WithHeadingRow
{
    use Importable;

    /** @var array<int, string> nomor baris Excel => pesan error */
    public array $errors = [];

    /**
     * @var array<int, string> nomor baris Excel => pesan peringatan LUNAK
     * (sub-tugas 3.12) — baris TETAP disimpan (bukan skip), cuma ditandai
     * untuk dicek manual admin. Terpisah dari $errors.
     */
    public array $warnings = [];

    public int $jumlahBerhasil = 0;

    private Collection $kategoriMap;

    public function __construct()
    {
        $this->kategoriMap = ProdukKategori::query()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $i => $row) {
            $baris = $i + 2; // +1 heading row, +1 index 0-based

            $nama = trim((string) ($row['nama'] ?? ''));

            if ($nama === '') {
                $this->errors[$baris] = 'Nama merek kosong.';

                continue;
            }

            // Kolasi DB (utf8mb4_unicode_ci) sudah case-insensitive, tapi
            // dicocokkan manual di sini supaya baris duplikat dilewati
            // dengan pesan jelas — bukan gagal diam-diam/exception 500
            // dari constraint unique.
            $sudahAda = Merek::query()
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
                ->exists();

            if ($sudahAda) {
                $this->errors[$baris] = "Merek \"{$nama}\" sudah ada.";

                continue;
            }

            // Sub-tugas 3.12 — lapis 2: mirip tapi tidak identik (exact-match
            // di atas TIDAK berubah) → PERINGATAN LUNAK, baris TETAP masuk.
            // Reuse threshold sama dengan cariNamaMirip()/namaMirip() (3.7) —
            // min 3 karakter, LIKE %nama%, limit 5.
            if (mb_strlen($nama) >= 3) {
                $mirip = Merek::query()
                    ->where('nama', 'like', '%' . $nama . '%')
                    ->limit(5)
                    ->pluck('nama');
                if ($mirip->isNotEmpty()) {
                    $this->warnings[$baris] = "\"{$nama}\" mirip data existing: " . $mirip->implode(', ') . '.';
                }
            }

            $merek = Merek::create([
                'nama'                  => $nama,
                'status'                => Merek::STATUS_APPROVED,
                'submitted_by_zasha_id' => null,
            ]);

            $kategoriMentah = trim((string) ($row['kategori'] ?? ''));
            if ($kategoriMentah !== '') {
                $kategoriIds = [];
                $kategoriTidakKetemu = [];

                foreach (explode(',', $kategoriMentah) as $namaKategori) {
                    $namaKategori = trim($namaKategori);
                    if ($namaKategori === '') {
                        continue;
                    }

                    $id = $this->kategoriMap->get(mb_strtolower($namaKategori));
                    if ($id === null) {
                        $kategoriTidakKetemu[] = $namaKategori;
                    } else {
                        $kategoriIds[] = $id;
                    }
                }

                if (! empty($kategoriIds)) {
                    $merek->kategoris()->sync($kategoriIds);
                }

                if (! empty($kategoriTidakKetemu)) {
                    $pesan = 'Kategori tidak ditemukan: ' . implode(', ', $kategoriTidakKetemu) . '.';
                    $this->warnings[$baris] = isset($this->warnings[$baris])
                        ? $this->warnings[$baris] . ' ' . $pesan
                        : $pesan;
                }
            }

            $this->jumlahBerhasil++;
        }
    }
}
