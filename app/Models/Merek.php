<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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

    protected $table = 'mereks';

    protected $fillable = [
        'nama',
    ];

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function produkMasters(): HasMany
    {
        return $this->hasMany(ProdukMaster::class, 'merek_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('nama');
    }
}
