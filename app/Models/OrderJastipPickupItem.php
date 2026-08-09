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
 * @property string $status               'pending'|'dikunci'|'ditolak' — flow auto-accept 60 detik
 *                                          + tolak manual (case-32).
 * @property \Illuminate\Support\Carbon|null $koreksi_expired_at
 * @property int    $urutan
 */
class OrderJastipPickupItem extends Model
{
    protected $table = 'order_jastip_pickup_items';

    public const STATUS_PENDING = 'pending';
    public const STATUS_DIKUNCI = 'dikunci';
    // Pelanggan menolak koreksi harga mitra (case-32, merevisi keputusan lama
    // §5.4 "tidak ada tolak"). Item TETAP di DB (histori), cuma dikeluarkan
    // dari subtotal/total di semua titik yang menghitung (lihat subtotal()).
    public const STATUS_DITOLAK = 'ditolak';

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

    /**
     * Item `ditolak` dikeluarkan dari perhitungan (return 0) di SATU tempat
     * ini — semua caller yang sum() subtotal() (presenter, Filament, dst)
     * otomatis konsisten tanpa perlu filter status berulang di tiap titik.
     */
    public function subtotal(): int
    {
        if ($this->statusEfektif() === self::STATUS_DITOLAK) {
            return 0;
        }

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

    /**
     * Item sudah final (dikunci ATAU ditolak) — tidak bisa diubah lagi lewat
     * endpoint kunci/tolak apa pun (case-32: begitu efektif `dikunci`, tidak
     * bisa ditolak belakangan; begitu `ditolak`, tidak bisa dikunci
     * belakangan). Dipakai sebagai guard bersama di kunciPickupItem() dan
     * tolakPickupItem() (OrderApiController).
     */
    public function isFinal(): bool
    {
        return in_array($this->statusEfektif(), [self::STATUS_DIKUNCI, self::STATUS_DITOLAK], true);
    }
}
