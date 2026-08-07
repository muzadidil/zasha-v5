<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Voucher — voucher gratis ongkir per toko (kampanye akuisisi
 * pelanggan, bukan diskon produk permanen seperti ongkir_mode).
 *
 * Order yang pakai voucher ini SELALU terkunci ke pemilik toko —
 * lihat JastipKurirService::alasanTidakBolehDilempar().
 *
 * @property int      $id
 * @property string   $kode
 * @property int      $jastip_toko_id
 * @property int      $kuota_total
 * @property int      $kuota_terpakai
 * @property bool     $aktif
 * @property ?\Illuminate\Support\Carbon $berlaku_sampai
 */
class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'jastip_toko_id',
        'kuota_total',
        'kuota_terpakai',
        'aktif',
        'berlaku_sampai',
    ];

    protected function casts(): array
    {
        return [
            'kuota_total'    => 'integer',
            'kuota_terpakai' => 'integer',
            'aktif'          => 'boolean',
            'berlaku_sampai' => 'datetime',
        ];
    }

    public function jastipToko(): BelongsTo
    {
        return $this->belongsTo(JastipToko::class, 'jastip_toko_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Kuota masih tersisa? */
    public function adaKuota(): bool
    {
        return $this->kuota_terpakai < $this->kuota_total;
    }

    /** Belum lewat tanggal berlaku (null = tidak ada batas)? */
    public function belumExpired(): bool
    {
        return $this->berlaku_sampai === null || $this->berlaku_sampai->isFuture();
    }

    /** Voucher valid dipakai sekarang (aktif + kuota + belum expired)? */
    public function bisaDipakai(): bool
    {
        return $this->aktif && $this->adaKuota() && $this->belumExpired();
    }
}
