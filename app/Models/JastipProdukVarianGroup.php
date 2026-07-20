<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model JastipProdukVarianGroup — grup pilihan varian produk jastip.
 *
 * Contoh: "Topping" (wajib=false, maks_pilih=2, tipe_harga=tambahan),
 * "Ukuran" (wajib=true, maks_pilih=1, tipe_harga=ganti).
 *
 * `tipe_harga` menentukan cara hitung `tambah_harga` tiap varian di grup
 * ini (lihat `ProdukApiController::upsertVarianGroups()`):
 *   - 'ganti'    : harga varian menggantikan harga dasar produk.
 *   - 'tambahan' : harga varian ditambahkan ke harga dasar (boleh 0 = gratis).
 *
 * @property int    $id
 * @property int    $jastip_produk_id
 * @property string $nama
 * @property bool   $wajib
 * @property int    $maks_pilih
 * @property string $tipe_harga 'ganti'|'tambahan'
 * @property int    $urutan
 */
class JastipProdukVarianGroup extends Model
{
    use HasFactory;

    protected $table = 'jastip_produk_varian_groups';

    protected $fillable = [
        'jastip_produk_id',
        'nama',
        'wajib',
        'maks_pilih',
        'tipe_harga',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'wajib'      => 'boolean',
            'maks_pilih' => 'integer',
            'urutan'     => 'integer',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function produk(): BelongsTo
    {
        return $this->belongsTo(JastipProduk::class, 'jastip_produk_id');
    }

    public function varians(): HasMany
    {
        return $this->hasMany(JastipProdukVarian::class, 'group_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
