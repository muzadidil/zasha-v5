<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * OrderKurirDetail — titik jemput barang (pengirim, FIXED) + titik antar
 * (penerima) untuk order kategori tipe_lokasi='kurir'.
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
class OrderKurirDetail extends Model
{
    protected $table = 'order_kurir_detail';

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
