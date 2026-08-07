<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model OrderJastipPickup — satu titik alamat penjemputan dalam order
 * Jastip Custom (belanja bebas tanpa katalog produk).
 *
 * Order Jastip Custom bisa punya >1 titik pickup (mis. beli di 2 toko
 * berbeda dalam 1 order) — ongkir dihitung via JastipMultiWarungOngkirService
 * dengan pola yang sama seperti multi-warung katalog (lihat
 * JastipOrderApiController), cuma titiknya diinput manual oleh pelanggan.
 *
 * @property int    $id
 * @property int    $order_id
 * @property string $alamat
 * @property float  $lat
 * @property float  $lng
 * @property int    $urutan
 */
class OrderJastipPickup extends Model
{
    protected $table = 'order_jastip_pickups';

    protected $fillable = [
        'order_id',
        'alamat',
        'lat',
        'lng',
        'urutan',
        'visited_at',
    ];

    protected function casts(): array
    {
        return [
            'lat'        => 'decimal:7',
            'lng'        => 'decimal:7',
            'urutan'     => 'integer',
            'visited_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Rincian item (nama/qty/harga satuan) untuk titik pickup ini — opsional. */
    public function items(): HasMany
    {
        return $this->hasMany(OrderJastipPickupItem::class)->orderBy('urutan');
    }
}
