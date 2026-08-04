<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * OrderJastipDetail — titik jemput barang (toko/warung, FIXED) + titik
 * antar (pelanggan) untuk order kategori tipe_lokasi='jastip' GENERIK
 * (bukan jastip katalog — order katalog tetap pakai jastip_toko_id +
 * order_jastip_items, model ini tidak dipakai untuk itu).
 *
 * @property int    $id
 * @property int    $order_id
 * @property string $jemput_alamat
 * @property float  $jemput_lat
 * @property float  $jemput_lng
 * @property string $antar_alamat
 * @property float  $antar_lat
 * @property float  $antar_lng
 */
class OrderJastipDetail extends Model
{
    protected $table = 'order_jastip_detail';

    protected $fillable = [
        'order_id',
        'jemput_alamat',
        'jemput_lat',
        'jemput_lng',
        'antar_alamat',
        'antar_lat',
        'antar_lng',
    ];

    protected function casts(): array
    {
        return [
            'jemput_lat' => 'float',
            'jemput_lng' => 'float',
            'antar_lat'  => 'float',
            'antar_lng'  => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
