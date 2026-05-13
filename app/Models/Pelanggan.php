<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * Model Pelanggan
 *
 * Entitas pengguna yang memposting order di marketplace Zasha.
 * Tidak punya saldo internal — pembayaran ke Zasha dilakukan langsung.
 *
 * @property int    $id
 * @property string $uuid
 * @property string $nama
 * @property string $email
 * @property string $hp
 * @property ?string $ktp_nik
 * @property int    $tier      1 = standar, 2 = verifikasi penuh
 * @property string $status    active|suspended
 */
class Pelanggan extends Model
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /** Kolom yang boleh diisi via mass-assignment. */
    protected $fillable = [
        'uuid',
        'nama',
        'email',
        'hp',
        'password',
        'ktp_nik',
        'ktp_foto',
        'sim_foto',
        'skck_foto',
        'foto_rumah',
        'tier',
        'status',
    ];

    /** Kolom yang disembunyikan saat di-serialize. */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Cast tipe data kolom agar konsisten saat dibaca dari DB.
     */
    protected function casts(): array
    {
        return [
            'tier' => 'integer',
            'password' => 'hashed',
        ];
    }

    /**
     * Boot model — auto-generate UUID saat record dibuat.
     */
    protected static function booted(): void
    {
        static::creating(function (self $pelanggan) {
            if (empty($pelanggan->uuid)) {
                $pelanggan->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Tier 2 = pelanggan sudah upload KTP+SIM+SKCK+foto rumah.
     */
    public function isTier2(): bool
    {
        return $this->tier === 2;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    /**
     * Order yang diposting pelanggan ini.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Rating yang DITERIMA pelanggan ini (dari zasha).
     */
    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'to_id')
            ->where('to_type', Rating::TO_PELANGGAN);
    }

    /**
     * True jika ada order selesai dimana pelanggan belum kasih rating
     * ke zasha (lonceng kedip merah di Pelanggan App).
     */
    public function hasPendingRatings(): bool
    {
        return Order::query()
            ->where('pelanggan_id', $this->id)
            ->where('status', 'selesai')
            ->whereDoesntHave('ratings', function ($q) {
                $q->where('from_type', Rating::FROM_PELANGGAN)
                    ->where('from_id', $this->id);
            })
            ->exists();
    }
}
