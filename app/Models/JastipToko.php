<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
     * Warung fisik yang toko ini "gabung" jualan di situ — Warung Master
     * shared antar toko sejak 16 Agustus 2026, lihat App\Models\JastipWarung.
     *
     * `role` pivot ('owner'/'kontributor'/'anggota', lihat migration
     * 2026_08_16_160000) dibawa serta — 'owner'/'kontributor' dipakai cek
     * hak edit data warung, sedangkan hak jual produk berlaku untuk SEMUA
     * role (termasuk 'anggota') selama masih jadi anggota pivot.
     */
    public function warungs(): BelongsToMany
    {
        return $this->belongsToMany(JastipWarung::class, 'jastip_toko_warung', 'jastip_toko_id', 'jastip_warung_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    /** Voucher gratis ongkir milik toko ini. */
    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class, 'jastip_toko_id');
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
     * Koordinat efektif toko.
     *
     * DULU fallback ke lokasi operasi mitra pemilik (`zashas.lokasi_lat/
     * lokasi_lng`) kalau toko belum isi lat/lng sendiri — dihapus 2 Agustus
     * 2026. Fallback itu mengasumsikan "lokasi akun mitra ≈ lokasi fisik
     * toko", yang valid di model lama (mitra jualan dari rumah sendiri)
     * tapi SALAH sejak ada `JastipWarung` (warung fisik tempat UMKM
     * berkumpul, lokasinya independen dari akun mitra manapun yang
     * kebetulan reseller dari situ). Bug nyata: ongkir dihitung dari lokasi
     * akun mitra (bisa kebetulan sangat dekat pelanggan) alih-alih lokasi
     * warung sungguhan, membuat ongkir salah/terlalu murah.
     *
     * Sekarang null kalau toko belum isi lat/lng — caller WAJIB menangani
     * null ini (lihat guard di `JastipOrderApiController::store`, order
     * tidak boleh dibuat kalau pickup tidak resolve ke koordinat manapun).
     */
    public function latEfektif(): ?float
    {
        return $this->lat !== null ? (float) $this->lat : null;
    }

    public function lngEfektif(): ?float
    {
        return $this->lng !== null ? (float) $this->lng : null;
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
