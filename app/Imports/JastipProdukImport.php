<?php

namespace App\Imports;

use App\Models\JastipToko;
use App\Models\ProdukKategori;
use App\Models\SatuanProduk;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import bulk produk jastip dari Excel — mitra upload banyak produk sekaligus
 * (ganti input manual satu-satu).
 *
 * Kolektif, bukan fail-all: baris valid tetap disimpan, baris invalid
 * dicatat di $errors (nomor baris + alasan) untuk ditampilkan ke mitra.
 * Kategori/satuan dicocokkan by nama (case-insensitive) — kalau tidak
 * ketemu, produk tetap disimpan tanpa kategori/satuan (bukan gagal).
 *
 * Sengaja TIDAK menangani varian (grup + tipe_harga ganti/tambahan +
 * sub-opsi + foto per varian, lihat VarianGroupSubmit di app Flutter
 * mitra) — struktur itu terlalu kompleks untuk 1 baris Excel datar
 * tanpa risiko salah mapping. Produk dengan varian tetap dilengkapi
 * manual lewat form edit setelah import.
 */
class JastipProdukImport implements ToCollection, WithHeadingRow
{
    use Importable;

    /** @var array<int, string> nomor baris (Excel, sudah +header) => pesan error */
    public array $errors = [];

    public int $jumlahBerhasil = 0;

    private Collection $kategoriMap;

    private Collection $satuanMap;

    public function __construct(private readonly JastipToko $toko)
    {
        $this->kategoriMap = ProdukKategori::query()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);

        $this->satuanMap = SatuanProduk::query()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $i => $row) {
            $baris = $i + 2; // +1 heading row, +1 index 0-based → nomor baris asli di Excel

            $nama = trim((string) ($row['nama_produk'] ?? $row['nama'] ?? ''));
            $hargaMentah = $row['harga'] ?? null;
            $stokMentah = $row['stok'] ?? null;
            $harga = $this->sanitizeNumeric($hargaMentah);
            $stok = $this->sanitizeNumeric($stokMentah);

            if ($nama === '') {
                $this->errors[$baris] = 'Nama produk kosong.';

                continue;
            }

            if (! is_numeric($harga) || (float) $harga < 0) {
                $this->errors[$baris] = "Harga tidak valid: '{$hargaMentah}'.";

                continue;
            }

            if (! is_numeric($stok) || (int) $stok < 0) {
                $this->errors[$baris] = "Stok tidak valid: '{$stokMentah}'.";

                continue;
            }

            $kategoriNama = trim((string) ($row['kategori'] ?? ''));
            $kategoriId = $kategoriNama !== ''
                ? $this->kategoriMap->get(mb_strtolower($kategoriNama))
                : null;

            $satuanNama = trim((string) ($row['satuan'] ?? ''));
            $satuanId = $satuanNama !== ''
                ? $this->satuanMap->get(mb_strtolower($satuanNama))
                : null;

            $this->toko->produks()->create([
                'nama'               => $nama,
                'deskripsi'          => trim((string) ($row['deskripsi'] ?? '')) ?: null,
                'kategori'           => $kategoriId ? $kategoriNama : null,
                'produk_kategori_id' => $kategoriId,
                'satuan_produk_id'   => $satuanId,
                'harga'              => (float) $harga,
                'stok'               => (int) $stok,
                'is_tersedia'        => true,
                'is_promo'           => false,
                'urutan'             => 0,
            ]);

            $this->jumlahBerhasil++;
        }
    }

    /**
     * Bersihkan input angka dari format currency Indonesia sebelum divalidasi/di-cast.
     * Kebiasaan input ID: titik = pemisah ribuan, koma = pemisah desimal (kebalikan en-US).
     * "Rp 15.000" / "15.000" → "15000". "15.000,50" → "15000.50". Angka murni tidak berubah.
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

        // Titik = ribuan (dibuang), koma = desimal (jadi titik) — locale ID.
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);

        return $value;
    }
}
