<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Model Kategori — master kategori order.
 *
 * Slug auto-generate dari nama saat create kalau tidak diisi manual,
 * supaya admin tidak perlu pikirkan format snake_case-nya.
 *
 * @property int     $id
 * @property string  $slug
 * @property string  $nama
 * @property ?string $deskripsi
 * @property ?string $icon
 * @property bool    $is_sensitif
 * @property int     $harga_minimum   Harga minimum harga_ajuan untuk kategori ini (Bidding Tahap A)
 * @property bool    $is_active
 * @property int     $urutan
 * @property ?string $label_alamat_pickup Label kartu titik A saat butuh_alamat_pickup=true (mis. "Jemput Saya Di"). Null = fallback default jastip.
 * @property ?string $label_alamat_tujuan Label field alamat utama saat butuh_alamat_pickup=true (mis. "Antar Ke"). Null = fallback default jastip.
 */
class Kategori extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    /**
     * Tipe lokasi 3-titik (menggantikan mekanisme generic
     * `butuh_alamat_pickup` untuk kategori baru — lihat
     * docs/rencana/refactor-3-titik-jastip-ojek.md §3). null = kategori
     * 1-titik biasa.
     */
    public const TIPE_LOKASI_OJEK   = 'ojek';
    public const TIPE_LOKASI_JASTIP = 'jastip';
    public const TIPE_LOKASI_KURIR  = 'kurir';

    public const TIPE_LOKASI_OPTIONS = [
        self::TIPE_LOKASI_OJEK   => 'Ojek (jemput penumpang + tujuan)',
        self::TIPE_LOKASI_JASTIP => 'Jastip (jemput barang + antar pelanggan)',
        self::TIPE_LOKASI_KURIR  => 'Kurir (jemput barang + antar penerima)',
    ];

    protected $table = 'kategoris';

    protected $fillable = [
        'slug',
        'nama',
        'deskripsi',
        'icon',
        'is_sensitif',
        'harga_minimum',
        'radius_notifikasi_km',
        'timeout_menit',
        'is_active',
        'urutan',
        // Jastip / kurir / ojek — 2 titik lokasi + estimasi harga (LEGACY)
        'butuh_alamat_pickup',
        'estimasi_harga_aktif',
        'tarif_per_km',
        'label_alamat_pickup',
        'label_alamat_tujuan',
        // Tipe lokasi 3-titik (ojek/jastip/kurir) — menggantikan legacy di atas utk kategori baru
        'tipe_lokasi',
        // Template rincian (admin) — label dropdown varian + flag jadwal
        'label_varian',
        'butuh_jadwal',
        'boleh_tawar_bawah',
    ];

    protected function casts(): array
    {
        return [
            'is_sensitif'          => 'boolean',
            'harga_minimum'        => 'integer',
            'is_active'            => 'boolean',
            'urutan'               => 'integer',
            'timeout_menit'        => 'integer',
            'butuh_alamat_pickup'  => 'boolean',
            'estimasi_harga_aktif' => 'boolean',
            'tarif_per_km'         => 'integer',
            'butuh_jadwal'         => 'boolean',
            'boleh_tawar_bawah'    => 'boolean',
        ];
    }

    /**
     * Auto-generate slug dari nama saat create kalau slug kosong.
     * Saat update, slug tidak di-recalculate (mencegah URL/lookup berubah).
     */
    protected static function booted(): void
    {
        static::creating(function (self $kategori) {
            if (empty($kategori->slug) && ! empty($kategori->nama)) {
                $kategori->slug = Str::slug($kategori->nama, '_');
            }
        });
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'kategori_id');
    }

    /**
     * Mitra (Zasha) yang melayani kategori ini (pivot: kategori_zasha).
     */
    public function zashas(): BelongsToMany
    {
        return $this->belongsToMany(Zasha::class, 'kategori_zasha');
    }

    /**
     * Template rincian harga (diisi admin) — dropdown varian.
     */
    public function rincianVarians(): HasMany
    {
        return $this->hasMany(KategoriRincianVarian::class, 'kategori_id');
    }

    /**
     * Template rincian harga (diisi admin) — item + harga minimum.
     */
    public function rincianItems(): HasMany
    {
        return $this->hasMany(KategoriRincianItem::class, 'kategori_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeSensitif(Builder $q): Builder
    {
        return $q->where('is_sensitif', true);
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
