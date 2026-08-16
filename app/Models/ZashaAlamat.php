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

    /**
     * Auto-provisioning JastipToko (sub-tugas 2.2, case-2) — jalur
     * REGISTRASI BARU. Dipasang di sini (bukan Zasha::created()) karena
     * saat registrasi, ZashaAlamat default dibuat SETELAH Zasha di dalam
     * transaction yang sama (lihat ZashaAuthController::register()) — jadi
     * baru di titik INI data alamat/lat/lng sungguhan tersedia untuk
     * mengisi JastipToko. Lihat Zasha::provisionJastipTokoJikaPerlu() untuk
     * jalur kedua (admin ubah golongan mitra existing).
     */
    protected static function booted(): void
    {
        static::created(function (self $alamat) {
            if (! $alamat->is_default) {
                return;
            }

            $zasha = $alamat->zasha;
            if ($zasha) {
                Zasha::provisionJastipTokoJikaPerlu($zasha, $alamat);
            }
        });
    }
}
