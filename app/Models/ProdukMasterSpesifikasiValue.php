<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nilai spesifikasi per Produk Master (mis. RAM="8GB" untuk master
 * "iPhone 12"). Lihat
 * solution_and_problem/case-11-spesifikasi-produk-per-kategori.md.
 *
 * @property int    $id
 * @property int    $produk_master_id
 * @property int    $produk_kategori_spesifikasi_field_id
 * @property string $nilai
 */
class ProdukMasterSpesifikasiValue extends Model
{
    protected $table = 'produk_master_spesifikasi_values';

    protected $fillable = [
        'produk_master_id',
        'produk_kategori_spesifikasi_field_id',
        'nilai',
    ];

    public function produkMaster(): BelongsTo
    {
        return $this->belongsTo(ProdukMaster::class, 'produk_master_id');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(ProdukKategoriSpesifikasiField::class, 'produk_kategori_spesifikasi_field_id');
    }
}
