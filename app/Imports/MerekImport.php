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

            Merek::create([
                'nama'                  => $nama,
                'status'                => Merek::STATUS_APPROVED,
                'submitted_by_zasha_id' => null,
            ]);

            $this->jumlahBerhasil++;
        }
    }
}
