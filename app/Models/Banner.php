<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Banner carousel beranda pelanggan — gambar utuh (ilustrasi + teks +
 * badge sudah jadi 1 file, didesain admin di luar app lalu di-upload),
 * dibaca app pelanggan lewat GET /v1/banners (public, tanpa auth).
 *
 * Keputusan Muzadidil 4 Agustus 2026: menggantikan _JastipBanner yang
 * sebelumnya hardcode teks/warna di Flutter — sekarang admin bisa ganti
 * banner (gambar + tujuan tap) kapan saja tanpa perlu update aplikasi.
 */
class Banner extends Model
{
    protected $fillable = [
        'gambar',
        'target_route',
        'urutan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'urutan'   => 'integer',
        ];
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->gambar ? Storage::disk('public')->url($this->gambar) : null,
        );
    }

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true)->orderBy('urutan');
    }
}
