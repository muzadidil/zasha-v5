<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Model ProdukMaster — data master produk (case-3, "Produk Master").
 *
 * Dikurasi ADMIN saja lewat Filament — seller memilih & memakai, tidak
 * bikin/edit sendiri. Lihat docs/solution_and_problem/case-3-detail-produk.md.
 *
 * @property int      $id
 * @property string   $nama
 * @property ?int     $merek_id
 * @property ?int     $produk_kategori_id
 * @property ?int     $satuan_produk_id
 * @property ?float   $berat
 * @property ?int     $isi_per_satuan
 * @property ?string  $deskripsi
 * @property bool     $is_active
 */
class ProdukMaster extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    public const STATUS_APPROVED = 'approved';
    public const STATUS_PENDING = 'pending';
    public const STATUS_REJECTED = 'rejected';

    protected $table = 'produk_masters';

    protected $fillable = [
        'nama',
        'merek_id',
        'produk_kategori_id',
        'satuan_produk_id',
        'berat',
        'panjang',
        'lebar',
        'tinggi',
        'mudah_pecah',
        'makhluk_hidup',
        'isi_per_satuan',
        'harga_referensi',
        'deskripsi',
        'is_active',
        'status',
        'rejected_reason',
        'submitted_by_zasha_id',
    ];

    protected function casts(): array
    {
        return [
            'berat'          => 'decimal:2',
            'panjang'        => 'decimal:2',
            'lebar'          => 'decimal:2',
            'tinggi'         => 'decimal:2',
            'mudah_pecah'    => 'boolean',
            'makhluk_hidup'  => 'boolean',
            'isi_per_satuan' => 'integer',
            'harga_referensi' => 'integer',
            'is_active'      => 'boolean',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function merek(): BelongsTo
    {
        return $this->belongsTo(Merek::class, 'merek_id');
    }

    public function produkKategori(): BelongsTo
    {
        return $this->belongsTo(ProdukKategori::class, 'produk_kategori_id');
    }

    public function satuanProduk(): BelongsTo
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_produk_id');
    }

    public function produks(): HasMany
    {
        return $this->hasMany(JastipProduk::class, 'produk_master_id');
    }

    /**
     * Barcode master — 1:BANYAK (pabrik ganti kemasan = barcode baru,
     * barang sama). Lihat docs/solution_and_problem/case-3-detail-produk.md § A2.
     */
    public function barcodes(): HasMany
    {
        return $this->hasMany(ProdukMasterBarcode::class, 'produk_master_id');
    }

    /**
     * Seller yang mengusulkan master ini (sub-tugas 3.4). NULL = dibuat
     * admin langsung.
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(Zasha::class, 'submitted_by_zasha_id');
    }

    /**
     * Nilai spesifikasi produk (RAM/Storage/Warna/dll) — key-value sesuai
     * field yang didefinisikan admin per kategori. Sub-tugas case-11.
     */
    public function spesifikasis(): HasMany
    {
        return $this->hasMany(ProdukMasterSpesifikasiValue::class, 'produk_master_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /**
     * WAJIB dipakai di semua titik pencarian yang diakses seller (lihat
     * case-3-detail-produk.md sub-tugas 3.4) — usulan pending TIDAK boleh
     * bocor ke pencarian seller lain. `is_active` beda konsep (nonaktifkan
     * master valid), keduanya biasanya dipakai BERSAMA di query seller.
     */
    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_APPROVED);
    }

    /* =========================================================================
     | Media (foto master — dipakai bersama semua seller yang memakai master ini)
     | =======================================================================*/

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('foto')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Contain, 512, 512)
            ->format('webp')
            ->nonQueued();
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->getFirstMedia('foto')?->getUrl('thumb');
    }
}
