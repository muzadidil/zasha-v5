<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model ProdukPpob — katalog produk PPOB prabayar (Pulsa/Data/PLN/Games)
 * dari Digiflazz.
 *
 * Harga jual TIDAK disimpan di kolom manapun — dihitung on-the-fly lewat
 * accessor `harga_jual` (harga_modal + markup) supaya perubahan harga
 * modal dari Digiflazz tidak pernah "kebawa" jadi harga jual basi.
 *
 * @property int      $id
 * @property string   $kode_produk
 * @property string   $nama_produk
 * @property string   $kategori
 * @property string   $brand
 * @property ?string  $tipe
 * @property int      $harga_modal
 * @property int      $markup
 * @property bool     $aktif
 * @property bool     $stok_tersedia
 * @property ?string  $deskripsi
 * @property ?\Illuminate\Support\Carbon $synced_at
 * @property-read int $harga_jual
 */
class ProdukPpob extends Model
{
    use HasFactory;

    protected $table = 'produk_ppobs';

    /**
     * Kategori yang diambil dari Digiflazz price list — single source of
     * truth dipakai DigiflazzService (filter sync) & ProdukPpobResource
     * (filter dropdown), sisanya dibuang.
     */
    public const KATEGORI_OPTIONS = [
        'Pulsa' => 'Pulsa',
        'Data'  => 'Data',
        'PLN'   => 'PLN',
        'Games' => 'Games',
    ];

    protected $fillable = [
        'kode_produk',
        'nama_produk',
        'kategori',
        'brand',
        'tipe',
        'harga_modal',
        'markup',
        'aktif',
        'stok_tersedia',
        'deskripsi',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'harga_modal'   => 'integer',
            'markup'        => 'integer',
            'aktif'         => 'boolean',
            'stok_tersedia' => 'boolean',
            'synced_at'     => 'datetime',
        ];
    }

    /* =========================================================================
     | Accessor
     | =======================================================================*/

    /**
     * Harga jual = harga_modal + markup, dihitung saat dipanggil (bukan
     * disimpan). Harga Digiflazz berubah sendiri — kalau harga jual disimpan
     * mati, bisa jual rugi tanpa ketahuan.
     */
    public function getHargaJualAttribute(): int
    {
        return $this->harga_modal + $this->markup;
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('aktif', true)->where('stok_tersedia', true);
    }
}
