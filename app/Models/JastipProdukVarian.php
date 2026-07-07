<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model JastipProdukVarian — satu pilihan varian dalam sebuah grup.
 *
 * Contoh: "Cokelat" (tambah_harga=3000), "Keju" (tambah_harga=2000).
 *
 * @property int    $id
 * @property int    $group_id
 * @property string $nama
 * @property float  $tambah_harga
 * @property int    $urutan
 */
class JastipProdukVarian extends Model
{
    use HasFactory;

    protected $table = 'jastip_produk_varians';

    protected $fillable = [
        'group_id',
        'nama',
        'tambah_harga',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'tambah_harga' => 'decimal:2',
            'urutan'       => 'integer',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function group(): BelongsTo
    {
        return $this->belongsTo(JastipProdukVarianGroup::class, 'group_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
