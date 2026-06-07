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
 * @property ?string $alamat
 * @property ?float  $lat
 * @property ?float  $lng
 * @property bool    $is_aktif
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
        'alamat',
        'lat',
        'lng',
        'is_aktif',
        'boleh_kelola_produk',
        'tarif_per_km',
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

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('is_aktif', true);
    }
}
