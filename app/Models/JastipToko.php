<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model JastipToko — toko jastip milik mitra (Fase 1).
 *
 * Relasi: 1 mitra (Zasha) = 1 toko (unique FK zasha_id).
 * Produk: hasMany JastipProduk (cascade delete via DB).
 *
 * @property int     $id
 * @property int     $zasha_id
 * @property string  $nama_toko
 * @property ?string $deskripsi
 * @property ?string $foto
 * @property ?string $foto_cover
 * @property ?string $alamat
 * @property ?float  $lat
 * @property ?float  $lng
 * @property bool    $is_aktif
 * @property ?string $jam_buka
 * @property ?string $jam_tutup
 */
class JastipToko extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jastip_toko';

    protected $fillable = [
        'zasha_id',
        'nama_toko',
        'deskripsi',
        'foto',
        'foto_cover',
        'alamat',
        'lat',
        'lng',
        'is_aktif',
        'boleh_kelola_produk',
        'tarif_per_km',
        'jam_buka',
        'jam_tutup',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif'             => 'boolean',
            'boleh_kelola_produk'  => 'boolean',
            'lat'                  => 'float',
            'lng'                  => 'float',
            'tarif_per_km'         => 'decimal:2',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function zasha(): BelongsTo
    {
        return $this->belongsTo(Zasha::class);
    }

    public function produks(): HasMany
    {
        return $this->hasMany(JastipProduk::class, 'toko_id');
    }

    /**
     * Warung fisik di bawah toko ini — lihat App\Models\JastipWarung.
     */
    public function warungs(): HasMany
    {
        return $this->hasMany(JastipWarung::class, 'jastip_toko_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('is_aktif', true);
    }

    /* =========================================================================
     | Helper
     | =======================================================================*/

    /**
     * Cek apakah toko sedang dalam jam operasional SEKARANG (WIB, hardcode
     * Asia/Jakarta — Zasha cuma operasi di Jember). `jam_buka`/`jam_tutup`
     * TIDAK di-cast (tetap string "HH:MM:SS" dari kolom TIME) — perbandingan
     * string zero-padded aman untuk urutan waktu format ini.
     *
     * Null di salah satu/kedua kolom = toko dianggap buka 24 jam / belum
     * diisi jadwal (default aman untuk toko lama, tidak perlu backfill).
     *
     * Menangani jam tutup "lewat tengah malam" (mis. buka 18:00, tutup
     * 02:00) — jam_tutup < jam_buka berarti rentang buka menyeberang hari.
     */
    /**
     * Koordinat efektif toko — pakai lat/lng toko kalau ada, fallback ke
     * lokasi operasi mitra pemilik (`zashas.lokasi_lat/lokasi_lng`).
     * Menghindari "data lokasi toko tidak lengkap" padahal mitra sudah
     * set lokasi operasi di pengaturan akun.
     */
    public function latEfektif(): ?float
    {
        if ($this->lat !== null) {
            return (float) $this->lat;
        }

        return $this->zasha?->lokasi_lat !== null ? (float) $this->zasha->lokasi_lat : null;
    }

    public function lngEfektif(): ?float
    {
        if ($this->lng !== null) {
            return (float) $this->lng;
        }

        return $this->zasha?->lokasi_lng !== null ? (float) $this->zasha->lokasi_lng : null;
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
