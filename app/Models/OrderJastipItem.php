<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model OrderJastipItem — line item produk jastip dalam satu order.
 *
 * harga + biaya_admin adalah SNAPSHOT saat order dibuat — tidak berubah
 * walau harga produk di-edit setelah order terbuat.
 *
 * @property int      $id
 * @property int      $order_id
 * @property ?int     $jastip_produk_id   null jika produk sudah dihapus
 * @property int      $qty
 * @property float    $harga              snapshot harga saat order
 * @property ?float   $biaya_admin        snapshot biaya admin saat order
 */
class OrderJastipItem extends Model
{
    use HasFactory;

    protected $table = 'order_jastip_items';

    protected $fillable = [
        'order_id',
        'jastip_produk_id',
        'qty',
        'harga',
        'biaya_admin',
    ];

    protected function casts(): array
    {
        return [
            'qty'         => 'integer',
            'harga'       => 'decimal:2',
            'biaya_admin' => 'decimal:2',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(JastipProduk::class, 'jastip_produk_id');
    }

    public function varians(): HasMany
    {
        return $this->hasMany(OrderJastipItemVarian::class, 'order_jastip_item_id');
    }

    /* =========================================================================
     | Helper
     | =======================================================================*/

    /** Subtotal item = (harga + biaya_admin + sum tambah_harga varian) × qty. */
    public function subtotal(): float
    {
        $tambahHargaVarian = $this->varians->sum(fn ($v) => (float) $v->tambah_harga);

        return ((float) $this->harga + (float) ($this->biaya_admin ?? 0) + $tambahHargaVarian) * $this->qty;
    }
}
