<?php

namespace App\Imports;

use App\Models\Merek;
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

            Merek::create([
                'nama'                  => $nama,
                'status'                => Merek::STATUS_APPROVED,
                'submitted_by_zasha_id' => null,
            ]);

            $this->jumlahBerhasil++;
        }
    }
}
