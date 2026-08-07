<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model OrderJastipPickupItem — satu baris rincian item (nama + qty + harga
 * satuan) untuk SATU titik pickup jastip (OrderJastipPickup). Beda dari
 * `order_jastip_items` (produk katalog jastip toko) — ini rincian bebas
 * (nama teks manual) untuk order jastip form biasa (bidding), diinput
 * pelanggan saat posting, BISA DIKOREKSI mitra setelah sepakat/berjalan
 * (lihat MitraOrderApiController::updatePickupItemHarga).
 *
 * Total baris = qty × harga_satuan, dihitung on-the-fly (subtotal()) —
 * tidak disimpan redundan.
 *
 * @property int    $id
 * @property int    $order_jastip_pickup_id
 * @property string $nama_item
 * @property int    $qty
 * @property int    $harga_satuan
 * @property int    $urutan
 */
class OrderJastipPickupItem extends Model
{
    protected $table = 'order_jastip_pickup_items';

    protected $fillable = [
        'order_jastip_pickup_id',
        'nama_item',
        'qty',
        'harga_satuan',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'qty'          => 'integer',
            'harga_satuan' => 'integer',
            'urutan'       => 'integer',
        ];
    }

    public function pickup(): BelongsTo
    {
        return $this->belongsTo(OrderJastipPickup::class, 'order_jastip_pickup_id');
    }

    public function subtotal(): int
    {
        return $this->qty * $this->harga_satuan;
    }
}
