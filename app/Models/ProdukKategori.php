<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Model ProdukKategori — master kategori PRODUK jastip (Makanan/Minuman/dll).
 *
 * TERPISAH dari App\Models\Kategori (master kategori ORDER/jasa — driver,
 * kuli, dll). Jangan tertukar — beda konsep, beda level data.
 *
 * Slug auto-generate dari nama saat create kalau tidak diisi manual,
 * pola sama dengan Kategori::booted().
 *
 * @property int     $id
 * @property string  $slug
 * @property string  $nama
 * @property ?string $icon
 * @property bool    $is_active
 * @property int     $urutan
 */
class ProdukKategori extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    protected $table = 'produk_kategoris';

    protected $fillable = [
        'slug',
        'nama',
        'icon',
        'is_active',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'urutan'    => 'integer',
        ];
    }

    /**
     * Auto-generate slug dari nama saat create kalau slug kosong.
     * Saat update, slug tidak di-recalculate (mencegah lookup berubah).
     */
    protected static function booted(): void
    {
        static::creating(function (self $produkKategori) {
            if (empty($produkKategori->slug) && ! empty($produkKategori->nama)) {
                $produkKategori->slug = Str::slug($produkKategori->nama, '_');
            }
        });
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function produks(): HasMany
    {
        return $this->hasMany(JastipProduk::class, 'produk_kategori_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }

    /* =========================================================================
     | Media (icon gambar — dinamis via admin, mirip foto produk)
     | =======================================================================*/

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('icon')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('icon')
            ->fit(Fit::Contain, 128, 128)
            ->format('webp')
            ->nonQueued();
    }

    /**
     * URL icon gambar (konversi webp 128x128). Null kalau belum di-upload
     * (fallback ke heroicon/emoji kolom `icon` di sisi tampilan).
     */
    public function getIconImageUrlAttribute(): ?string
    {
        return $this->getFirstMedia('icon')?->getUrl('icon');
    }
}
