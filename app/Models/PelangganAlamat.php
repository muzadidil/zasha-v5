<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model PelangganAlamat — alamat tersimpan milik pelanggan.
 *
 * Satu pelanggan bisa punya banyak alamat. is_default = true
 * menandai yang auto-selected di form posting order.
 *
 * @property int     $id
 * @property int     $pelanggan_id
 * @property string  $label         "Rumah", "Kantor", "Kos", dll.
 * @property string  $alamat        alamat lengkap (max 500 char)
 * @property ?float  $lokasi_lat
 * @property ?float  $lokasi_lng
 * @property bool    $is_default
 */
class PelangganAlamat extends Model
{
    protected $fillable = [
        'pelanggan_id',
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

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }
}
