<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * Model Pelanggan
 *
 * Entitas pengguna yang memposting order di marketplace Zasha.
 * Tidak punya saldo internal — pembayaran ke Zasha dilakukan langsung.
 *
 * Auth: login pakai nomor HP + password, verifikasi via OTP WhatsApp (Fonnte).
 *
 * @property int     $id
 * @property string  $uuid
 * @property string  $nama
 * @property ?string $email
 * @property string  $hp
 * @property ?string $ktp_nik
 * @property int     $tier               1 = standar, 2 = verifikasi penuh
 * @property string  $status             pending|active|suspended
 * @property ?string $otp_code
 * @property ?\Carbon\Carbon $otp_expired_at
 * @property ?\Carbon\Carbon $hp_verified_at
 * @property ?\Carbon\Carbon $last_login_at
 */
class Pelanggan extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /** Kolom yang boleh diisi via mass-assignment. */
    protected $fillable = [
        'uuid',
        'nama',
        'email',
        'hp',
        'avatar',
        'password',
        'ktp_nik',
        'ktp_foto',
        'sim_foto',
        'skck_foto',
        'foto_rumah',
        'tier',
        'status',
        'otp_code',
        'otp_expired_at',
        'hp_verified_at',
        'last_login_at',
    ];

    /** Kolom yang disembunyikan saat di-serialize. */
    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    /**
     * Cast tipe data kolom agar konsisten saat dibaca dari DB.
     */
    protected function casts(): array
    {
        return [
            'tier' => 'integer',
            'password' => 'hashed',
            'otp_expired_at' => 'datetime',
            'hp_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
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

    /* =========================================================================
     | Helper Methods
     | =======================================================================*/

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

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /**
     * Cek apakah nomor HP sudah diverifikasi via OTP.
     */
    public function isHpVerified(): bool
    {
        return !is_null($this->hp_verified_at);
    }

    /* =========================================================================
     | Accessors
     | =======================================================================*/

    /**
     * URL public foto profil. Null kalau belum upload (UI fallback ke inisial).
     * Path tersimpan di kolom `avatar` (relatif ke disk 'public').
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            return $this->avatar
                ? Storage::disk('public')->url($this->avatar)
                : null;
        });
    }

    /**
     * Huruf inisial nama (untuk avatar fallback).
     * Pakai mb_substr supaya aman untuk multibyte (Unicode).
     */
    protected function initial(): Attribute
    {
        return Attribute::get(fn (): string => mb_strtoupper(mb_substr($this->nama ?? '', 0, 1)));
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
     * Semua alamat tersimpan pelanggan ini.
     */
    public function alamats(): HasMany
    {
        return $this->hasMany(PelangganAlamat::class)->orderByDesc('is_default')->orderBy('created_at');
    }

    /**
     * Alamat default pelanggan (hasOne shortcut — relasi ke is_default = true).
     */
    public function alamatDefault(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PelangganAlamat::class)->where('is_default', true);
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