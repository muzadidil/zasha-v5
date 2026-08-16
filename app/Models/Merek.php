<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Merek — master merek produk (Sabun Giv, Indomie, Aqua, dst).
 *
 * Lookup table sederhana, dipakai oleh ProdukMaster. Lihat
 * docs/solution_and_problem/case-3-detail-produk.md.
 *
 * @property int    $id
 * @property string $nama
 */
class Merek extends Model
{
    use HasFactory;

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
}
