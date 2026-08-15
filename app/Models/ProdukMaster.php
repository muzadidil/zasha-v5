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

    protected $table = 'produk_masters';

    protected $fillable = [
        'nama',
        'merek_id',
        'produk_kategori_id',
        'satuan_produk_id',
        'berat',
        'isi_per_satuan',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'berat'          => 'decimal:2',
            'isi_per_satuan' => 'integer',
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

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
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
