<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model JastipWarung — sub-toko fisik di bawah satu JastipToko (akun mitra).
 *
 * Satu mitra reselling dari BEBERAPA warung fisik berbeda, masing-masing
 * punya lokasi + jam operasional sendiri (beda dari toko induk & dari
 * warung lain). Produk pilih warung asalnya (nullable — kosong = pakai
 * lokasi/jam toko induk langsung, untuk mitra simple 1-warung).
 *
 * Pola method (`latEfektif`/`lngEfektif`/`sedangBuka`) SENGAJA sama persis
 * dengan JastipToko — fallback berantai: Warung -> Toko -> Zasha.
 *
 * Lihat docs/fitur/warung-per-produk.md untuk aturan bisnis lengkap.
 *
 * @property int     $id
 * @property int     $jastip_toko_id
 * @property string  $nama
 * @property ?string $alamat
 * @property ?float  $lat
 * @property ?float  $lng
 * @property ?string $jam_buka
 * @property ?string $jam_tutup
 * @property bool    $is_aktif
 */
class JastipWarung extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jastip_warung';

    protected $fillable = [
        'jastip_toko_id',
        'nama',
        'alamat',
        'lat',
        'lng',
        'jam_buka',
        'jam_tutup',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'lat'      => 'float',
            'lng'      => 'float',
            'is_aktif' => 'boolean',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function toko(): BelongsTo
    {
        return $this->belongsTo(JastipToko::class, 'jastip_toko_id');
    }

    public function produks(): HasMany
    {
        return $this->hasMany(JastipProduk::class, 'warung_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('is_aktif', true);
    }

    /* =========================================================================
     | Helper — pola sama persis JastipToko, fallback ke toko induk kalau kosong.
     | =======================================================================*/

    public function latEfektif(): ?float
    {
        if ($this->lat !== null) {
            return (float) $this->lat;
        }

        return $this->toko?->latEfektif();
    }

    public function lngEfektif(): ?float
    {
        if ($this->lng !== null) {
            return (float) $this->lng;
        }

        return $this->toko?->lngEfektif();
    }

    public function sedangBuka(): bool
    {
        if ($this->jam_buka === null || $this->jam_tutup === null) {
            return true;
        }

        $sekarang = now('Asia/Jakarta')->format('H:i:s');

        if ($this->jam_tutup < $this->jam_buka) {
            return $sekarang >= $this->jam_buka || $sekarang < $this->jam_tutup;
        }

        return $sekarang >= $this->jam_buka && $sekarang < $this->jam_tutup;
    }
}
