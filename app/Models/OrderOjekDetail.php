<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * OrderOjekDetail — titik jemput (penumpang, FIXED) + tujuan untuk order
 * kategori tipe_lokasi='ojek'. Terpisah dari lokasi live driver
 * (orders.lokasi_mitra_lat/lng) supaya titik jemput tidak pernah
 * tertukar/berubah saat driver bergerak — lihat
 * docs/rencana/refactor-3-titik-jastip-ojek.md §1.
 *
 * @property int    $id
 * @property int    $order_id
 * @property string $jemput_alamat
 * @property float  $jemput_lat
 * @property float  $jemput_lng
 * @property string $tujuan_alamat
 * @property float  $tujuan_lat
 * @property float  $tujuan_lng
 */
class OrderOjekDetail extends Model
{
    protected $table = 'order_ojek_detail';

    protected $fillable = [
        'order_id',
        'jemput_alamat',
        'jemput_lat',
        'jemput_lng',
        'tujuan_alamat',
        'tujuan_lat',
        'tujuan_lng',
    ];

    protected function casts(): array
    {
        return [
            'jemput_lat' => 'float',
            'jemput_lng' => 'float',
            'tujuan_lat' => 'float',
            'tujuan_lng' => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
