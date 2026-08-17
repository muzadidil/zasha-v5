<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
 * @property ?int    $parent_id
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
        'parent_id',
        'slug',
        'nama',
        'icon',
        'is_active',
        'tampilkan_dimensi',
        'tampilkan_sifat_barang',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_active'              => 'boolean',
            'tampilkan_dimensi'      => 'boolean',
            'tampilkan_sifat_barang' => 'boolean',
            'urutan'                 => 'integer',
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

    /**
     * Kategori induk (nullable = kategori level teratas). Sub-tugas 3.9.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Kategori anak langsung. Sub-tugas 3.9.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Merek yang di-assign ke kategori ini (many-to-many). Sub-tugas 3.9 —
     * dikelola dari sisi Merek::kategoris(), bukan di sini (satu tempat
     * kelola saja, lihat MerekResource).
     */
    public function mereks(): BelongsToMany
    {
        return $this->belongsToMany(Merek::class, 'kategori_merek');
    }

    /**
     * Field spesifikasi produk untuk kategori ini (mis. RAM/Storage/Warna
     * untuk kategori "Hape"), dikelola admin. Sub-tugas case-11.
     */
    public function spesifikasiFields(): HasMany
    {
        return $this->hasMany(ProdukKategoriSpesifikasiField::class, 'produk_kategori_id');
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

    public function scopeRoots(Builder $q): Builder
    {
        return $q->whereNull('parent_id');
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

    /* =========================================================================
     | Helper — kategori bertingkat (sub-tugas 3.9)
     | =======================================================================*/

    /**
     * Label "Induk > Sub > Sub-sub" jalan ke atas lewat relasi parent.
     * Batas 10 lompatan sebagai jaga-jaga kalau ada siklus yang lolos dari
     * validasi form (seharusnya tidak pernah terjadi).
     */
    public function breadcrumbLabel(): string
    {
        $parts = [$this->nama];
        $node  = $this;
        $depth = 0;

        while ($node->parent && $depth < 10) {
            $node    = $node->parent;
            $parts[] = $node->nama;
            $depth++;
        }

        return implode(' > ', array_reverse($parts));
    }
}
