<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Model Merek — master merek produk (Sabun Giv, Indomie, Aqua, dst).
 *
 * Lookup table sederhana, dipakai oleh ProdukMaster. Lihat
 * docs/solution_and_problem/case-3-detail-produk.md.
 *
 * Logo (sub-tugas 3.8) — ADMIN SAJA yang upload (form usul merek seller
 * TIDAK diubah, tetap cuma field nama). Pola media collection SAMA
 * PERSIS `ProdukMaster` — collection `logo` (bukan `foto`, supaya jelas
 * beda konteks dari foto produk master).
 *
 * @property int    $id
 * @property string $nama
 */
class Merek extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    public const STATUS_APPROVED = 'approved';
    public const STATUS_PENDING = 'pending';
    public const STATUS_REJECTED = 'rejected';

    protected $table = 'mereks';

    protected $fillable = [
        'nama',
        'status',
        'rejected_reason',
        'submitted_by_zasha_id',
    ];

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function produkMasters(): HasMany
    {
        return $this->hasMany(ProdukMaster::class, 'merek_id');
    }

    /**
     * Seller yang mengusulkan merek ini (sub-tugas 3.4). NULL = dibuat
     * admin langsung.
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(Zasha::class, 'submitted_by_zasha_id');
    }

    /**
     * Kategori produk tempat merek ini muncul (many-to-many, sub-tugas 3.9)
     * — dipakai ProdukMasterResource untuk mengerucutkan dropdown Merek
     * sesuai kategori yang dipilih.
     */
    public function kategoris(): BelongsToMany
    {
        return $this->belongsToMany(ProdukKategori::class, 'kategori_merek');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('nama');
    }

    /**
     * WAJIB dipakai di semua titik pencarian yang diakses seller (lihat
     * case-3-detail-produk.md sub-tugas 3.4) — usulan pending TIDAK boleh
     * bocor ke pencarian seller lain.
     */
    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_APPROVED);
    }

    /* =========================================================================
     | Media (logo — admin saja yang upload, lihat ProdukMasterResource
     | untuk pola form/table yang sama)
     | =======================================================================*/

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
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

    public function getLogoUrlAttribute(): ?string
    {
        return $this->getFirstMedia('logo')?->getUrl('thumb');
    }
}
