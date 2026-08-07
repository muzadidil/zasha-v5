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
 * @property string $status               'pending'|'dikunci' — flow auto-accept 60 detik.
 * @property \Illuminate\Support\Carbon|null $koreksi_expired_at
 * @property int    $urutan
 */
class OrderJastipPickupItem extends Model
{
    protected $table = 'order_jastip_pickup_items';

    public const STATUS_PENDING = 'pending';
    public const STATUS_DIKUNCI = 'dikunci';

    protected $fillable = [
        'order_jastip_pickup_id',
        'nama_item',
        'qty',
        'harga_satuan',
        'status',
        'koreksi_expired_at',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'qty'                => 'integer',
            'harga_satuan'       => 'integer',
            'koreksi_expired_at' => 'datetime',
            'urutan'             => 'integer',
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

    /**
     * Status efektif untuk OUTPUT — lazy-expiry auto-accept (mirror pola
     * BiddingService::lazyExpireIfTimeout, tapi READ-ONLY: tidak menulis ke
     * DB di sini, cukup dianggap 'dikunci' begitu now() > koreksi_expired_at
     * walau baris DB masih 'pending'. Hostinger tidak punya queue worker,
     * jadi tidak ada proses background yang menutup baris ini secara
     * eksplisit — evaluasi lazy tiap kali dibaca sudah cukup, sama seperti
     * order timeout biasa.
     */
    public function statusEfektif(): string
    {
        if (
            $this->status === self::STATUS_PENDING
            && $this->koreksi_expired_at !== null
            && now()->greaterThan($this->koreksi_expired_at)
        ) {
            return self::STATUS_DIKUNCI;
        }

        return $this->status;
    }
}
