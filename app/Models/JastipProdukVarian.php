<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model JastipProdukVarian — satu pilihan varian dalam sebuah grup.
 *
 * Contoh: "Standard" (harga=10000), "Extra" (harga=12000).
 *
 * `harga` = ABSOLUT, sumber kebenaran untuk UI mitra (Tahap B, diisi via
 * ProdukApiController). `tambah_harga` = DELTA dari harga dasar produk,
 * dihitung otomatis oleh ProdukApiController setiap kali varian
 * disimpan/diupdate — dipakai `JastipOrderApiController` (checkout
 * pelanggan) untuk hitung total harga order. JANGAN hitung ulang
 * `tambah_harga` di tempat lain — sumbernya cuma satu (lihat
 * ProdukApiController::upsertVarianGroups()).
 *
 * @property int     $id
 * @property int     $group_id
 * @property string  $nama
 * @property ?float  $harga
 * @property float   $tambah_harga
 * @property ?string $foto
 * @property ?array  $subopsi  daftar pilihan dropdown setelah varian dicentang
 * @property int     $urutan
 */
class JastipProdukVarian extends Model
{
    use HasFactory;

    protected $table = 'jastip_produk_varians';

    protected $fillable = [
        'group_id',
        'nama',
        'harga',
        'tambah_harga',
        'foto',
        'subopsi',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'harga'        => 'decimal:2',
            'tambah_harga' => 'decimal:2',
            'subopsi'      => 'array',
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
