<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model JastipProduk — produk dalam toko jastip mitra.
 *
 * Harga TETAP (bukan bidding — itu Tahap berikutnya).
 * Ongkir dihandle terpisah via bidding Tahap B nanti.
 *
 * @property int     $id
 * @property int     $toko_id
 * @property string  $nama
 * @property ?string $deskripsi
 * @property float   $harga
 * @property ?string $foto
 * @property bool    $is_tersedia
 * @property int     $urutan
 */
class JastipProduk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jastip_produk';

    protected $fillable = [
        'toko_id',
        'nama',
        'deskripsi',
        'kategori',
        'produk_kategori_id',
        'harga',
        'harga_promo',
        'stok',
        'terjual',
        'biaya_admin',
        'foto',
        'is_tersedia',
        'is_promo',
        'urutan',
    ];

    /** Opsi kategori produk — single source of truth untuk form + API. */
    public const KATEGORI_OPTIONS = [
        'Makanan'  => 'Makanan',
        'Minuman'  => 'Minuman',
        'Snack'    => 'Snack',
        'Sembako'  => 'Sembako',
        'Lainnya'  => 'Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'harga'       => 'decimal:2',
            'harga_promo' => 'decimal:2',
            'stok'        => 'integer',
            'terjual'     => 'integer',
            'biaya_admin' => 'decimal:2',
            'is_tersedia' => 'boolean',
            'is_promo'    => 'boolean',
            'urutan'      => 'integer',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function toko(): BelongsTo
    {
        return $this->belongsTo(JastipToko::class, 'toko_id');
    }

    public function produkKategori(): BelongsTo
    {
        return $this->belongsTo(ProdukKategori::class, 'produk_kategori_id');
    }

    public function varianGroups(): HasMany
    {
        return $this->hasMany(JastipProdukVarianGroup::class, 'jastip_produk_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeTersedia(Builder $q): Builder
    {
        return $q->where('is_tersedia', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
