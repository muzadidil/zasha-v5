<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Model JastipProduk — produk dalam toko jastip mitra.
 *
 * Harga TETAP (bukan bidding — itu Tahap berikutnya).
 * Ongkir dihandle terpisah via bidding Tahap B nanti.
 *
 * @property int     $id
 * @property int     $toko_id
 * @property string  $nama
 * @property ?string $deskripsi
 * @property float   $harga
 * @property ?string $foto
 * @property bool    $is_tersedia
 * @property int     $urutan
 * @property bool    $boleh_kurir_lain  false (default) = order produk ini
 *   terkunci ke pemilik toko sendiri, kurir lain tidak boleh ambil sama
 *   sekali walau toko sedang sibuk. Lihat JastipKurirService::bolehDilempar().
 * @property ?int    $produk_master_id  nullable — terisi berarti nama/berat/
 *   deskripsi/foto ikut ProdukMaster, bukan milik produk ini sendiri.
 * @property ?string $barcode  hasil scan sisi seller, TIDAK unique (beda
 *   dari ProdukMaster::barcode yang unique) — dipakai admin mencocokkan
 *   & mengangkat jadi master kalau belum ada.
 */
class JastipProduk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jastip_produk';

    protected $fillable = [
        'toko_id',
        'nama',
        'deskripsi',
        'kategori',
        'produk_kategori_id',
        'merek_id',
        'produk_master_id',
        'barcode',
        'satuan_produk_id',
        'isi_per_satuan',
        'harga',
        'harga_promo',
        'stok',
        'berat',
        'satuan_berat',
        'panjang',
        'lebar',
        'tinggi',
        'mudah_pecah',
        'makhluk_hidup',
        'terjual',
        'biaya_admin',
        'foto',
        'is_tersedia',
        'is_promo',
        'urutan',
        'ongkir_mode',
        'ongkir_potongan_persen',
        'warung_id',
        'boleh_kurir_lain',
    ];

    /** Opsi kategori produk — single source of truth untuk form + API. */
    public const KATEGORI_OPTIONS = [
        'Makanan'  => 'Makanan',
        'Minuman'  => 'Minuman',
        'Snack'    => 'Snack',
        'Sembako'  => 'Sembako',
        'Lainnya'  => 'Lainnya',
    ];

    /** Mode ongkir per produk — lihat docs/fitur/ongkir-per-produk.md. */
    public const ONGKIR_NORMAL   = 'normal';
    public const ONGKIR_GRATIS   = 'gratis';
    public const ONGKIR_POTONGAN = 'potongan';

    public const ONGKIR_MODE_OPTIONS = [
        self::ONGKIR_NORMAL   => 'Ongkir Normal',
        self::ONGKIR_GRATIS   => 'Gratis Ongkir',
        self::ONGKIR_POTONGAN => 'Potongan Ongkir',
    ];

    /** Satuan berat produk — opsional, murni info tampilan (bukan kalkulasi ongkir). */
    public const SATUAN_BERAT_GRAM = 'gram';
    public const SATUAN_BERAT_KG   = 'kg';

    public const SATUAN_BERAT_OPTIONS = [
        self::SATUAN_BERAT_GRAM => 'Gram',
        self::SATUAN_BERAT_KG   => 'Kg',
    ];

    protected function casts(): array
    {
        return [
            'harga'                  => 'decimal:2',
            'harga_promo'            => 'decimal:2',
            'stok'                   => 'integer',
            'berat'                  => 'integer',
            'isi_per_satuan'         => 'integer',
            'panjang'                => 'decimal:2',
            'lebar'                  => 'decimal:2',
            'tinggi'                 => 'decimal:2',
            'mudah_pecah'            => 'boolean',
            'makhluk_hidup'          => 'boolean',
            'terjual'                => 'integer',
            'biaya_admin'            => 'decimal:2',
            'is_tersedia'            => 'boolean',
            'is_promo'               => 'boolean',
            'urutan'                 => 'integer',
            'ongkir_potongan_persen' => 'integer',
            'boleh_kurir_lain'       => 'boolean',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function toko(): BelongsTo
    {
        return $this->belongsTo(JastipToko::class, 'toko_id');
    }

    /**
     * Warung fisik asal produk (nullable). Kosong = pakai lokasi/jam toko
     * langsung (mitra simple 1-warung) — lihat warungEfektif().
     */
    public function warung(): BelongsTo
    {
        return $this->belongsTo(JastipWarung::class, 'warung_id');
    }

    public function produkKategori(): BelongsTo
    {
        return $this->belongsTo(ProdukKategori::class, 'produk_kategori_id');
    }

    public function merek(): BelongsTo
    {
        return $this->belongsTo(Merek::class, 'merek_id');
    }

    /**
     * Master produk (nullable) — terisi berarti nama/berat/deskripsi/foto
     * IKUT MASTER, bukan milik produk ini sendiri. Lihat
     * docs/solution_and_problem/case-3-detail-produk.md.
     */
    public function produkMaster(): BelongsTo
    {
        return $this->belongsTo(ProdukMaster::class, 'produk_master_id');
    }

    public function satuanProduk(): BelongsTo
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_produk_id');
    }

    public function varianGroups(): HasMany
    {
        return $this->hasMany(JastipProdukVarianGroup::class, 'jastip_produk_id');
    }

    /**
     * Foto tambahan (Tahap A multi-gambar) — TIDAK termasuk kolom `foto`
     * lama. Urutan di tabel ini mulai dari 1 (0 dipakai kolom `foto`).
     */
    public function fotos(): HasMany
    {
        return $this->hasMany(JastipProdukFoto::class, 'jastip_produk_id')
            ->orderBy('urutan');
    }

    /* =========================================================================
     | Accessor
     | =======================================================================*/

    /**
     * Gabungan semua URL foto produk: kolom `foto` lama (urutan 0, kalau
     * ada) + relasi `fotos`. Backward compat — produk lama yang cuma
     * punya kolom `foto` tanpa record di `jastip_produk_fotos` tetap
     * tampil normal (array 1 elemen).
     *
     * FALLBACK KE FOTO MASTER (case-3 § A1 — keputusan user: "foto ikut
     * master, seller tidak isi ulang"): kalau produk ini TERTAUT master
     * (`produk_master_id` terisi) DAN sama sekali belum ada foto sendiri
     * (kolom `foto` maupun `fotos`), pakai foto `ProdukMaster` yang sama
     * dipakai bersama semua seller. Seller yang sudah upload foto sendiri
     * di produknya TIDAK ditimpa — foto sendiri selalu diutamakan.
     *
     * @return array<int, string>
     */
    public function getSemuaFotoUrlsAttribute(): array
    {
        $urls = [];

        if (! empty($this->foto)) {
            $urls[] = Storage::disk('public')->url($this->foto);
        }

        foreach ($this->fotos as $foto) {
            $urls[] = Storage::disk('public')->url($foto->path);
        }

        if (empty($urls) && $this->produk_master_id) {
            $fotoMaster = $this->produkMaster?->fotoUrl;
            if ($fotoMaster) {
                $urls[] = $fotoMaster;
            }
        }

        return $urls;
    }

    /**
     * URL foto TUNGGAL untuk kartu produk (thumbnail) — kolom `foto` sendiri
     * kalau ada, kalau tidak fallback ke foto `ProdukMaster` (aturan sama
     * seperti {@see getSemuaFotoUrlsAttribute()}). Dipakai di card produk
     * web (home, warung-detail, list produk mitra) yang cuma butuh 1 gambar,
     * bukan galeri penuh — supaya view tidak perlu tahu soal fallback master.
     */
    public function getFotoUtamaUrlAttribute(): ?string
    {
        if (! empty($this->foto)) {
            return Storage::disk('public')->url($this->foto);
        }

        if ($this->produk_master_id) {
            return $this->produkMaster?->fotoUrl;
        }

        return null;
    }

    /**
     * Lokasi & jam operasional EFEKTIF produk — pakai warung asal kalau
     * di-set, fallback ke toko induk langsung (mitra simple 1-warung, atau
     * produk belum di-assign ke warung tertentu).
     */
    public function lokasiLatEfektif(): ?float
    {
        return $this->warung?->latEfektif() ?? $this->toko?->latEfektif();
    }

    public function lokasiLngEfektif(): ?float
    {
        return $this->warung?->lngEfektif() ?? $this->toko?->lngEfektif();
    }

    public function sedangBuka(): bool
    {
        return $this->warung?->sedangBuka() ?? $this->toko?->sedangBuka() ?? true;
    }

    /**
     * Label selempang promo ongkir untuk foto produk (pelanggan). Null kalau
     * mode normal — sisi tampilan tidak render selempang.
     */
    public function getOngkirBadgeLabelAttribute(): ?string
    {
        return match ($this->ongkir_mode) {
            self::ONGKIR_GRATIS   => 'GRATIS ONGKIR',
            self::ONGKIR_POTONGAN => $this->ongkir_potongan_persen !== null
                ? 'ONGKIR -' . $this->ongkir_potongan_persen . '%'
                : null,
            default => null,
        };
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeTersedia(Builder $q): Builder
    {
        return $q->where('is_tersedia', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
