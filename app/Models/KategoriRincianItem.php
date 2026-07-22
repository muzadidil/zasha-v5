<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model KategoriRincianItem — item template rincian harga kategori.
 *
 * Contoh: "Mobil" min 250.000/hari, "Sopir" min 100.000/hari.
 * varian_id null = kategori tanpa dropdown (kuli, desain) — item
 * langsung tampil di form order. varian_id terisi = item hanya tampil
 * saat pelanggan pilih varian itu (Avanza vs Elf beda harga).
 *
 * Harga di sini adalah HARGA MINIMUM (pola kategoris.harga_minimum
 * dipecah per item) — pelanggan boleh menaikkan, tidak menurunkan.
 *
 * @property int    $id
 * @property int    $kategori_id
 * @property ?int   $varian_id
 * @property string $nama
 * @property int    $harga_minimum
 * @property string $satuan
 * @property int    $urutan
 */
class KategoriRincianItem extends Model
{
    protected $table = 'kategori_rincian_items';

    protected $fillable = [
        'kategori_id',
        'varian_id',
        'nama',
        'harga_minimum',
        'satuan',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'varian_id'     => 'integer',
            'harga_minimum' => 'integer',
            'urutan'        => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(KategoriRincianVarian::class, 'varian_id');
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
