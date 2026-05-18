<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model ZashaAlamat — alamat tersimpan milik zasha (mitra).
 *
 * Mirror dari PelangganAlamat. Satu zasha bisa punya beberapa alamat
 * (rumah, pos mangkal, dll). is_default = true menandai yang dipakai
 * sebagai default home base.
 *
 * @property int     $id
 * @property int     $zasha_id
 * @property string  $label
 * @property string  $alamat
 * @property ?float  $lokasi_lat
 * @property ?float  $lokasi_lng
 * @property bool    $is_default
 */
class ZashaAlamat extends Model
{
    protected $fillable = [
        'zasha_id',
        'label',
        'alamat',
        'lokasi_lat',
        'lokasi_lng',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'lokasi_lat' => 'float',
            'lokasi_lng' => 'float',
            'is_default' => 'boolean',
        ];
    }

    public function zasha(): BelongsTo
    {
        return $this->belongsTo(Zasha::class);
    }
}
