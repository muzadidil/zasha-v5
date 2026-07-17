<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model SatuanProduk — master satuan PRODUK jastip (Pcs/Porsi/Lembar/dll).
 *
 * Lookup table simpel — tanpa slug/is_active/soft delete (beda dengan
 * ProdukKategori). Dropdown dipilih mitra saat upload produk jastip.
 *
 * @property int    $id
 * @property string $nama
 * @property int    $urutan
 */
class SatuanProduk extends Model
{
    use HasFactory;

    protected $table = 'satuan_produks';

    protected $fillable = [
        'nama',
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

    public function produks(): HasMany
    {
        return $this->hasMany(JastipProduk::class, 'satuan_produk_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
