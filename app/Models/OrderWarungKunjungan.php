<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan "kurir sudah mampir di titik ini" untuk order jastip KATALOG
 * (case-28 Tahap A).
 *
 * Sengaja TERPISAH dari `order_jastip_pickups` milik Jastip Custom — lihat
 * alasan lengkap di migration `create_order_warung_kunjungan_table` dan
 * case-28 §3 (gerbang komisi).
 *
 * @property int         $order_id
 * @property string      $kunci      'w{warung_id}' atau 'toko'
 * @property int|null    $warung_id
 */
class OrderWarungKunjungan extends Model
{
    protected $table = 'order_warung_kunjungan';

    protected $fillable = [
        'order_id',
        'kunci',
        'warung_id',
        'visited_at',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
