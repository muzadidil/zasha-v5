<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Field spesifikasi produk per kategori (mis. kategori "Hape" → RAM,
 * Storage, Warna, Kondisi, Garansi), dikelola admin lewat
 * ProdukKategoriResource RelationManager. Lihat
 * solution_and_problem/case-11-spesifikasi-produk-per-kategori.md.
 *
 * @property int      $id
 * @property int      $produk_kategori_id
 * @property string   $label
 * @property string   $tipe   text|select
 * @property ?array   $opsi   daftar pilihan kalau tipe=select
 * @property bool     $wajib
 * @property int      $urutan
 */
class ProdukKategoriSpesifikasiField extends Model
{
    protected $table = 'produk_kategori_spesifikasi_fields';

    protected $fillable = [
        'produk_kategori_id',
        'label',
        'tipe',
        'opsi',
        'wajib',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'opsi'    => 'array',
            'wajib'   => 'boolean',
            'urutan'  => 'integer',
        ];
    }

    public function produkKategori(): BelongsTo
    {
        return $this->belongsTo(ProdukKategori::class, 'produk_kategori_id');
    }

    public function nilaiMasters(): HasMany
    {
        return $this->hasMany(ProdukMasterSpesifikasiValue::class, 'produk_kategori_spesifikasi_field_id');
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('label');
    }
}
