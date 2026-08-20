<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model JastipWarung — "Warung Master": data warung fisik SHARED antar
 * mitra (bukan lagi child eksklusif 1 toko sejak 16 Agustus 2026).
 *
 * Konteks bisnis: mitra Jastip adalah reseller, bukan pemilik warung
 * fisik. Warung fisik yang sama TIDAK boleh punya baris data duplikat —
 * mitra lain yang jualan dari warung yang sama "gabung" ke data yang
 * sudah ada (lihat pivot jastip_toko_warung), bukan bikin baris baru.
 * Produk BOLEH sama persis antar warung berbeda — yang tidak boleh
 * duplikat cuma datanya warung.
 *
 * Pola method (`latEfektif`/`lngEfektif`/`sedangBuka`) SENGAJA sama persis
 * dengan JastipToko, TAPI warung TIDAK fallback ke toko manapun lagi (satu
 * warung bisa dipakai banyak toko sekaligus, jadi "toko induk" sudah tidak
 * bermakna) — lat/lng/jam_buka/jam_tutup WAJIB diisi saat warung dibuat.
 *
 * Lihat solution_and_problem/sub/2.1-warung-master-backend.md untuk detail
 * refactor & docs/fitur/warung-per-produk.md untuk aturan bisnis produk.
 *
 * @property int     $id
 * @property string  $nama
 * @property ?string $deskripsi
 * @property ?string $foto
 * @property ?string $sampul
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
        'nama',
        'deskripsi',
        'foto',
        'sampul',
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

    /**
     * Semua toko (mitra) yang "gabung" jualan dari warung fisik ini.
     * `role` pivot ('owner'/'kontributor'/'anggota') dibawa serta — lihat
     * migration 2026_08_16_160000 & docblock
     * App\Http\Controllers\Api\Mitra\WarungApiController.
     */
    public function tokos(): BelongsToMany
    {
        return $this->belongsToMany(JastipToko::class, 'jastip_toko_warung', 'jastip_warung_id', 'jastip_toko_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    /** Toko yang berperan owner warung ini — tepat 1 (invariant dijaga di controller). */
    public function owner(): ?JastipToko
    {
        return $this->tokos()->wherePivot('role', 'owner')->first();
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
     | Helper — pola sama persis JastipToko, TIDAK ada fallback (lihat docblock kelas).
     | =======================================================================*/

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
