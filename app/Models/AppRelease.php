<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model AppRelease
 *
 * Master rilis aplikasi. 6 baris fix:
 *   (pelanggan|mitra) × (web|playstore|ios)
 *
 * Admin hanya EDIT version + url via Filament.
 * updated_at otomatis ter-update tiap save — dipakai sebagai "terakhir update".
 *
 * @property int     $id
 * @property string  $app_type   'pelanggan'|'mitra'
 * @property string  $platform   'web'|'playstore'|'ios'
 * @property ?string $version    mis. "1.2.0"
 * @property ?string $url        link APK atau store
 */
class AppRelease extends Model
{
    protected $fillable = [
        'app_type',
        'platform',
        'version',
        'url',
    ];

    /** Label tampil untuk app_type. */
    public function appTypeLabel(): string
    {
        return match ($this->app_type) {
            'pelanggan' => 'Pelanggan',
            'mitra'     => 'Mitra',
            default     => ucfirst($this->app_type),
        };
    }

    /** Label tampil untuk platform. */
    public function platformLabel(): string
    {
        return match ($this->platform) {
            'web'       => 'Web',
            'playstore' => 'Play Store',
            'ios'       => 'App Store (iOS)',
            default     => ucfirst($this->platform),
        };
    }
}
