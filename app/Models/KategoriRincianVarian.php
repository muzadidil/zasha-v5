<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model KategoriRincianVarian — opsi dropdown template rincian kategori.
 *
 * Contoh kategori "Charter Mobil": varian "Avanza/Xenia", "Elf".
 * Tiap varian punya set item rincian sendiri (KategoriRincianItem).
 * Diisi admin via Filament (KategoriResource), bukan mitra.
 *
 * @property int    $id
 * @property int    $kategori_id
 * @property string $nama
 * @property int    $urutan
 */
class KategoriRincianVarian extends Model
{
    protected $table = 'kategori_rincian_varians';

    protected $fillable = [
        'kategori_id',
        'nama',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KategoriRincianItem::class, 'varian_id');
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
