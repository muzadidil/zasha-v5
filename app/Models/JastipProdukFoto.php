<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model JastipProdukFoto — foto tambahan produk jastip (Tahap A
 * multi-gambar, max 5 foto/produk termasuk kolom `foto` lama di
 * JastipProduk).
 *
 * @property int    $id
 * @property int    $jastip_produk_id
 * @property string $path
 * @property int    $urutan
 */
class JastipProdukFoto extends Model
{
    use HasFactory;

    protected $table = 'jastip_produk_fotos';

    protected $fillable = [
        'jastip_produk_id',
        'path',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function produk(): BelongsTo
    {
        return $this->belongsTo(JastipProduk::class, 'jastip_produk_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan');
    }
}
