<?php

namespace App\Imports;

use App\Models\JastipProduk;
use App\Models\JastipToko;
use App\Models\JastipWarung;
use App\Models\Merek;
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
 * Kategori/satuan/warung_asal dicocokkan by nama (case-insensitive) — kalau
 * tidak ketemu, produk tetap disimpan tanpa kategori/satuan/warung (bukan
 * gagal). Warung di-scope ke toko pengimpor (nama warung tidak unik lintas
 * toko).
 *
 * Dedup nama produk (case-insensitive, di-scope ke toko ini), 20 Agustus
 * 2026:
 *  - Nama sudah ada di DATABASE (produk lama toko ini) → baris ini
 *    meng-UPDATE produk itu (bukan bikin produk baru duplikat). Cocok untuk
 *    upload ulang file yang sama buat perbarui harga/stok massal.
 *  - Nama SUDAH DIPAKAI BARIS LAIN dalam file yang SAMA (duplikat internal)
 *    → baris kedua dst DITOLAK (dicatat ke $errors), TIDAK memproses atau
 *    menimpa apa pun — supaya deterministik & baris pertama yang menang
 *    tidak diam-diam ketiban isi baris duplikat berikutnya.
 *
 * harga_promo & ongkir_mode/ongkir_potongan_persen: sama seperti
 * kategori/satuan, nilai tidak valid diabaikan diam-diam (fallback ke
 * "tidak promo" / "ongkir normal"), tidak menggagalkan baris.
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

    /**
     * nama produk (lowercase, trim) => id — produk BARU yang dibuat sheet
     * ini. Dipakai `JastipProdukVarianSheetImport` (case-16, multi-sheet)
     * supaya bisa langsung resolve produk_id tanpa re-query DB untuk produk
     * yang baru saja dibuat di sheet "Produk" yang sama. Mutable in-place
     * (put(), bukan reassign) — instance ini dibagi ke sub-import lain lewat
     * referensi objek Collection yang sama.
     */
    public Collection $produkIdMap;

    private Collection $kategoriMap;

    private Collection $satuanMap;

    private Collection $merekMap;

    private Collection $warungMap;

    public function __construct(private readonly JastipToko $toko)
    {
        $this->produkIdMap = new Collection();

        $this->kategoriMap = ProdukKategori::query()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);

        $this->satuanMap = SatuanProduk::query()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);

        $this->merekMap = Merek::query()->approved()->pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);

        // Warung di-scope ke toko ini saja — nama warung tidak unik lintas toko.
        // Bug 20 Agustus 2026: sebelumnya query langsung ke kolom
        // jastip_warung.jastip_toko_id yang SUDAH DIHAPUS sejak migration
        // 16 Agustus (warung jadi many-to-many via pivot jastip_toko_warung,
        // lihat bug-4) — bikin constructor ini SELALU crash SQL 500 untuk
        // SEMUA import Excel produk jastip, apapun isinya. Ganti ke relasi
        // pivot yang benar (JastipToko::warungs()), pola sama seperti
        // WarungApiController::findOwnedOr404().
        $this->warungMap = $this->toko->warungs()
            ->pluck('jastip_warung.id', 'jastip_warung.nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower(trim($nama)) => $id]);
    }

    public function collection(Collection $rows): void
    {
        // Nama produk (lowercase) yang SUDAH diproses baris sebelumnya dalam
        // file yang sama — tolak baris duplikat berikutnya, jangan diproses.
        $namaDiprosesFileIni = [];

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

            $namaKey = mb_strtolower($nama);
            if (isset($namaDiprosesFileIni[$namaKey])) {
                $this->errors[$baris] = "Nama produk '{$nama}' duplikat dalam file ini (baris {$namaDiprosesFileIni[$namaKey]} sudah dipakai) — baris ini dilewati.";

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

            $merekNama = trim((string) ($row['merek'] ?? ''));
            $merekId = $merekNama !== ''
                ? $this->merekMap->get(mb_strtolower($merekNama))
                : null;

            $isiPerSatuan = $this->sanitizeNumeric($row['isi_per_satuan'] ?? null);
            $isiPerSatuan = is_numeric($isiPerSatuan) ? (int) $isiPerSatuan : null;

            $barcode = trim((string) ($row['barcode'] ?? '')) ?: null;

            $warungNama = trim((string) ($row['warung_asal'] ?? ''));
            $warungId = $warungNama !== ''
                ? $this->warungMap->get(mb_strtolower($warungNama))
                : null;

            $bolehKurirLain = $this->parseBool($row['boleh_kurir_lain'] ?? null, default: true);

            $hargaPromoMentah = $row['harga_promo'] ?? null;
            $hargaPromo = $this->sanitizeNumeric($hargaPromoMentah);
            $isPromo = false;
            if (is_numeric($hargaPromo) && (float) $hargaPromo > 0) {
                if ((float) $hargaPromo < (float) $harga) {
                    $isPromo = true;
                } else {
                    $hargaPromo = null;
                }
            } else {
                $hargaPromo = null;
            }

            $ongkirModeNama = mb_strtolower(trim((string) ($row['ongkir_mode'] ?? '')));
            $ongkirMode = in_array($ongkirModeNama, [
                JastipProduk::ONGKIR_NORMAL,
                JastipProduk::ONGKIR_GRATIS,
                JastipProduk::ONGKIR_POTONGAN,
            ], true) ? $ongkirModeNama : JastipProduk::ONGKIR_NORMAL;

            $ongkirPotonganPersen = null;
            if ($ongkirMode === JastipProduk::ONGKIR_POTONGAN) {
                $persenMentah = $this->sanitizeNumeric($row['ongkir_potongan_persen'] ?? null);
                if (is_numeric($persenMentah) && (int) $persenMentah >= 1 && (int) $persenMentah <= 99) {
                    $ongkirPotonganPersen = (int) $persenMentah;
                } else {
                    $ongkirMode = JastipProduk::ONGKIR_NORMAL;
                }
            }

            $attrs = [
                'nama'                   => $nama,
                'deskripsi'              => trim((string) ($row['deskripsi'] ?? '')) ?: null,
                'kategori'               => $kategoriId ? $kategoriNama : null,
                'produk_kategori_id'     => $kategoriId,
                'merek_id'               => $merekId,
                'barcode'                => $barcode,
                'satuan_produk_id'       => $satuanId,
                'isi_per_satuan'         => $isiPerSatuan,
                'warung_id'              => $warungId,
                'harga'                  => (float) $harga,
                'harga_promo'            => $hargaPromo !== null ? (float) $hargaPromo : null,
                'stok'                   => (int) $stok,
                'is_promo'               => $isPromo,
                'ongkir_mode'            => $ongkirMode,
                'ongkir_potongan_persen' => $ongkirPotonganPersen,
                'boleh_kurir_lain'       => $bolehKurirLain,
            ];

            // Nama sudah dipakai produk lama toko ini → UPDATE produk itu
            // (bukan bikin duplikat baru). is_tersedia/urutan SENGAJA tidak
            // disentuh saat update — jangan diam-diam un-hide produk yang
            // mitra sembunyikan manual, atau reset urutan tampil kustom,
            // cuma gara-gara re-upload buat update harga/stok massal.
            $existing = $this->toko->produks()->whereRaw('LOWER(nama) = ?', [$namaKey])->first();
            if ($existing) {
                $existing->update($attrs);
                $produk = $existing;
            } else {
                $produk = $this->toko->produks()->create([
                    ...$attrs,
                    'is_tersedia' => true,
                    'urutan'      => 0,
                ]);
            }

            $namaDiprosesFileIni[$namaKey] = $baris;
            $this->produkIdMap->put($namaKey, $produk->id);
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

    /**
     * Terima nilai boolean fleksibel yang umum diketik user awam Excel:
     * "ya"/"tidak", "true"/"false", "1"/"0" (case-insensitive). Kosong/tidak
     * dikenali → pakai $default.
     */
    private function parseBool(mixed $value, bool $default): bool
    {
        if ($value === null) {
            return $default;
        }

        $value = mb_strtolower(trim((string) $value));

        if ($value === '') {
            return $default;
        }

        if (in_array($value, ['ya', 'true', '1', 'yes'], true)) {
            return true;
        }

        if (in_array($value, ['tidak', 'false', '0', 'no'], true)) {
            return false;
        }

        return $default;
    }
}
