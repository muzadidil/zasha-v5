<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model JastipItemKamus — kamus global nama item + harga referensi untuk
 * autocomplete rincian item Jastip multi-lokasi (case 13).
 *
 * Tumbuh otomatis dari ketikan pelanggan (lihat JastipKamusService), juga
 * bisa dikelola admin lewat Filament (JastipKamusResource). `nama_item`
 * disimpan lowercase (dinormalisasi di service) supaya match
 * case-insensitive cukup pakai unique index biasa, tanpa perlu LOWER()
 * di tiap query.
 *
 * @property int    $id
 * @property string $nama_item
 * @property int    $harga_satuan_terakhir
 * @property int    $jumlah_dipakai
 */
class JastipItemKamus extends Model
{
    protected $table = 'jastip_kamus';

    protected $fillable = [
        'nama_item',
        'harga_satuan_terakhir',
        'jumlah_dipakai',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan_terakhir' => 'integer',
            'jumlah_dipakai'        => 'integer',
        ];
    }
}
