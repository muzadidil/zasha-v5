<?php

namespace App\Models;

use Bavix\Wallet\Interfaces\Wallet;
use Bavix\Wallet\Interfaces\WalletFloat;
use Bavix\Wallet\Traits\HasWalletFloat;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Model Zasha
 *
 * Penyedia jasa di marketplace Zasha v5 (umbrella untuk segala profesi).
 * Punya:
 *  - Wallet (saldo komisi 5%) via bavix/laravel-wallet
 *  - Foto KTP & selfie via spatie/laravel-medialibrary
 *  - Audit trail perubahan status via spatie/laravel-activitylog
 *
 * @property int      $id
 * @property string   $uuid
 * @property string   $nama
 * @property string   $email
 * @property string   $hp
 * @property string   $ktp_nik
 * @property ?string  $device_fingerprint
 * @property ?array   $face_embedding
 * @property float    $rating_avg
 * @property int      $total_order
 * @property float    $total_komisi_dibayar
 * @property bool     $bonus_aktif
 * @property ?\Illuminate\Support\Carbon $bonus_expired_at
 * @property ?\Illuminate\Support\Carbon $bonus_matured_at
 * @property ?string  $bonus_matured_by  topup_first|referral_first|expired_no_action
 * @property string   $status         pending|active|suspended|blacklisted
 * @property ?string  $suspended_reason
 * @property ?\Illuminate\Support\Carbon $suspended_at
 * @property ?\Illuminate\Support\Carbon $verified_at
 * @property ?int     $verified_by
 *
 * @property-read int|float $balance       Saldo wallet (dari trait HasWallet)
 */
class Zasha extends Authenticatable implements HasMedia, Wallet, WalletFloat
{
    use HasApiTokens;         // laravel/sanctum: API token untuk Zasha Web Mobile
    use HasFactory;
    use HasWalletFloat;       // bavix: saldo komisi (Rupiah natural, decimal_places=2)
    use InteractsWithMedia;   // spatie: foto KTP & selfie
    use LogsActivity;         // spatie: audit trail
    use Notifiable;
    use SoftDeletes;

    /** Batas saldo minimum agar Zasha bisa lihat seluruh board (lihat MASTER SPEC § 8.1). */
    public const MIN_SALDO_BOARD = 25000;

    /** Nominal welcome bonus (Rupiah). */
    public const WELCOME_BONUS_AMOUNT = 25000;

    /** Masa berlaku welcome bonus dalam hari. */
    public const WELCOME_BONUS_TTL_DAYS = 30;

    /** Reason labels untuk kolom bonus_matured_by. */
    public const BONUS_MATURED_TOPUP_FIRST     = 'topup_first';
    public const BONUS_MATURED_REFERRAL_FIRST  = 'referral_first';
    public const BONUS_MATURED_EXPIRED         = 'expired_no_action';

    protected $fillable = [
        'uuid',
        'nama',
        'email',
        'hp',
        'avatar',
        'password',
        'otp_code',
        'otp_expired_at',
        'hp_verified_at',
        'last_login_at',
        'ktp_nik',
        'ktp_foto',
        'selfie_foto',
        'device_fingerprint',
        'face_embedding',
        'rating_avg',
        'total_order',
        'total_komisi_dibayar',
        'bonus_aktif',
        'bonus_expired_at',
        'bonus_matured_at',
        'bonus_matured_by',
        'status',
        'suspended_reason',
        'suspended_at',
        'verified_at',
        'verified_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'face_embedding'        => 'array',
            'bonus_aktif'           => 'boolean',
            'bonus_expired_at'      => 'datetime',
            'bonus_matured_at'      => 'datetime',
            'suspended_at'          => 'datetime',
            'verified_at'           => 'datetime',
            'otp_expired_at'        => 'datetime',
            'hp_verified_at'        => 'datetime',
            'last_login_at'         => 'datetime',
            'rating_avg'            => 'decimal:2',
            'total_komisi_dibayar'  => 'decimal:2',
            'password'              => 'hashed',
        ];
    }

    /**
     * Boot model — auto-generate UUID saat record dibuat.
     */
    protected static function booted(): void
    {
        static::creating(function (self $zasha) {
            if (empty($zasha->uuid)) {
                $zasha->uuid = (string) Str::uuid();
            }
        });
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    /**
     * Admin (user Filament) yang melakukan verifikasi.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Order2 yang diambil oleh zasha ini.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'zasha_id');
    }

    /**
     * Semua alamat tersimpan zasha ini.
     * Default di-urut depan supaya iterasi pertama selalu alamat aktif.
     */
    public function alamats(): HasMany
    {
        return $this->hasMany(ZashaAlamat::class)->orderByDesc('is_default')->orderBy('created_at');
    }

    /**
     * Alamat default zasha (hasOne shortcut — relasi ke is_default = true).
     */
    public function alamatDefault(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ZashaAlamat::class)->where('is_default', true);
    }

    /**
     * Rating yang DITERIMA zasha ini (dari pelanggan).
     */
    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'to_id')
            ->where('to_type', Rating::TO_ZASHA);
    }

    /**
     * True jika ada order selesai dimana zasha belum kasih rating
     * ke pelanggan (lonceng kedip merah di Zasha App).
     */
    public function hasPendingRatings(): bool
    {
        return Order::query()
            ->where('zasha_id', $this->id)
            ->where('status', 'selesai')
            ->whereDoesntHave('ratings', function ($q) {
                $q->where('from_type', Rating::FROM_ZASHA)
                    ->where('from_id', $this->id);
            })
            ->exists();
    }

    /* =========================================================================
     | Helper Status
     | =======================================================================*/

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isBlacklisted(): bool
    {
        return $this->status === 'blacklisted';
    }

    /* =========================================================================
     | Accessors — avatar (mirror dari Pelanggan model)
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
     * mb_substr supaya aman untuk multibyte (Unicode).
     */
    protected function initial(): Attribute
    {
        return Attribute::get(fn (): string => mb_strtoupper(mb_substr($this->nama ?? '', 0, 1)));
    }

    /**
     * Bonus dianggap aktif jika flag-nya true DAN belum expired.
     */
    public function isBonusAktif(): bool
    {
        if (! $this->bonus_aktif) {
            return false;
        }

        return $this->bonus_expired_at === null
            || $this->bonus_expired_at->isFuture();
    }

    /**
     * Saldo cukup untuk akses penuh board (≥ Rp 25.000).
     * Lihat MASTER SPEC § 8.1 — tampilan board berdasarkan saldo.
     */
    public function hasMinimumSaldo(): bool
    {
        return (float) $this->balanceFloat >= self::MIN_SALDO_BOARD;
    }

    /**
     * Batalkan ekspirasi welcome bonus — sisa saldo bonus menyatu jadi
     * saldo permanen Zasha.
     *
     * Dipanggil saat Zasha melakukan tindakan komitmen serius:
     *  - Topup pertama berhasil (TopupService::markPaid)
     *  - [Nanti] Menerima komisi referral pertama
     *  - Event lain yang ditetapkan bisnis
     *
     * Idempotent: aman dipanggil berkali-kali, hanya berefek saat
     * bonus_aktif=true. Tidak menyentuh saldo wallet sama sekali —
     * cuma flip flag & catat reason untuk audit.
     *
     * @param  string  $reason  Salah satu konstanta BONUS_MATURED_*
     * @return bool   true jika baru di-mature, false jika sudah/tidak pernah aktif
     */
    public function matureWelcomeBonus(string $reason): bool
    {
        if (! $this->bonus_aktif) {
            return false;
        }

        $this->forceFill([
            'bonus_aktif'      => false,
            'bonus_expired_at' => null,
            'bonus_matured_at' => now(),
            'bonus_matured_by' => $reason,
        ])->save();

        return true;
    }

    /**
     * Expire welcome bonus karena Zasha tidak topup/komitmen apapun selama
     * masa berlaku. Sisa saldo bonus ditarik kembali (max sebesar bonus
     * yang belum kepakai untuk komisi).
     *
     * Approximation: sisa bonus = max(0, WELCOME_BONUS_AMOUNT - total_komisi_dibayar)
     * Capped di balance saat ini supaya tidak overdraft kalau Zasha lain hal.
     *
     * @return float  Jumlah yang ditarik (0 kalau sudah habis dipakai)
     */
    public function expireWelcomeBonus(): float
    {
        if (! $this->bonus_aktif) {
            return 0.0;
        }

        $sisaBonus = max(
            0.0,
            (float) self::WELCOME_BONUS_AMOUNT - (float) $this->total_komisi_dibayar,
        );

        $ditarik = min($sisaBonus, (float) $this->balanceFloat);

        if ($ditarik > 0) {
            $this->withdrawFloat($ditarik, [
                'type'        => 'welcome_bonus_expired',
                'description' => 'Welcome bonus expired tanpa komitmen Zasha',
            ]);
        }

        $this->forceFill([
            'bonus_aktif'      => false,
            'bonus_matured_at' => now(),
            'bonus_matured_by' => self::BONUS_MATURED_EXPIRED,
        ])->save();

        return $ditarik;
    }

    /**
     * Warna badge untuk kolom rating_avg di table.
     * Skema: 0–2.99 danger, 3–3.99 warning, 4–4.49 info, 4.5–5 success.
     */
    public function getRatingBadgeColor(): string
    {
        $r = (float) $this->rating_avg;

        return match (true) {
            $r >= 4.5 => 'success',
            $r >= 4.0 => 'info',
            $r >= 3.0 => 'warning',
            default   => 'danger',
        };
    }

    /* =========================================================================
     | Media Library
     | =======================================================================*/

    /**
     * Daftar koleksi media yang valid untuk Zasha.
     *  - ktp    : foto KTP (1 file)
     *  - selfie : selfie pegang KTP (1 file)
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('ktp')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('selfie')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /* =========================================================================
     | Activity Log
     | =======================================================================*/

    /**
     * Konfigurasi audit trail.
     *
     * Log perubahan field status & verifikasi (bukan field statistik agar log
     * tidak membludak setiap kali rating/total_order ter-update). Author log
     * = admin yang sedang login (auto by Spatie via auth()->user()).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'status',
                'suspended_reason',
                'suspended_at',
                'verified_at',
                'verified_by',
                'bonus_aktif',
                'bonus_expired_at',
                'bonus_matured_at',
                'bonus_matured_by',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('zasha');
    }
}
