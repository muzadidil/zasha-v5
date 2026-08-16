<?php

namespace App\Models;

use Bavix\Wallet\Interfaces\Wallet;
use Bavix\Wallet\Models\Wallet as BavixWallet;
use Bavix\Wallet\Traits\HasWallet;
use Bavix\Wallet\Traits\HasWallets;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
 *  - Multi-wallet via bavix/laravel-wallet:
 *      * walletKomisi (slug='komisi'): welcome bonus + referral payout masuk sini
 *      * walletUtama  (slug='utama' ): topup Tokopay masuk sini
 *    Komisi 5% confirmPin dipotong dari SATU wallet (no-split, prefer komisi).
 *    Lihat App\Services\KomisiPayoutService.
 *  - Foto KTP & selfie via spatie/laravel-medialibrary
 *  - Audit trail perubahan status via spatie/laravel-activitylog
 *
 * @property int      $id
 * @property string   $uuid
 * @property string   $nama
 * @property string   $email
 * @property string   $hp
 * @property string   $ktp_nik
 * @property float    $rating_avg
 * @property int      $total_order
 * @property float    $total_komisi_dibayar
 * @property bool     $bonus_aktif    Pernah dapat welcome bonus (info only, no expiry — Batch 4)
 * @property ?\Illuminate\Support\Carbon $bonus_expired_at  NGANGGUR (drop Batch 5)
 * @property ?\Illuminate\Support\Carbon $bonus_matured_at  NGANGGUR (drop Batch 5)
 * @property ?string  $bonus_matured_by  NGANGGUR (drop Batch 5)
 * @property string   $status         pending|active|suspended|blacklisted
 * @property string   $golongan       umum|jastip (nav app mitra, lihat GOLONGAN_OPTIONS)
 * @property ?string  $suspended_reason
 * @property ?\Illuminate\Support\Carbon $suspended_at
 * @property ?string  $rejection_reason  Alasan reject terakhir (§5.3) — status kembali ke pending, mitra bisa upload ulang
 * @property ?\Illuminate\Support\Carbon $verified_at
 * @property ?int     $verified_by
 * @property ?string  $referral_code  Kode unik milik mitra ini, untuk ngundang downline
 * @property ?int     $upline_id      FK self ke zashas.id (null → fallback id=1)
 */
class Zasha extends Authenticatable implements HasMedia, Wallet
{
    use HasApiTokens;         // laravel/sanctum: API token untuk Zasha Web Mobile
    use HasFactory;
    use HasWallet;            // bavix: satisfy Wallet interface (deposit/withdraw on
                              // default wallet — default wallet STAYS EMPTY by convention,
                              // semua transaksi lewat walletKomisi() / walletUtama())
    use HasWallets;           // bavix: multi-wallet (komisi + utama, slug-based)
    use InteractsWithMedia;   // spatie: foto KTP & selfie
    use LogsActivity;         // spatie: audit trail
    use Notifiable;
    use SoftDeletes;

    /** Nominal welcome bonus (Rupiah). */
    public const WELCOME_BONUS_AMOUNT = 25000;

    /** Wallet slug — single source of truth, dipakai di KomisiPayoutService & callers. */
    public const WALLET_KOMISI = 'komisi';
    public const WALLET_UTAMA  = 'utama';

    /** Panjang referral code (alphanumeric uppercase). */
    public const REFERRAL_CODE_LENGTH = 8;

    /**
     * Golongan mitra — menentukan "dunia" nav mana yang dipakai app
     * zasha_mitra (papan+tab terpisah per golongan). 1 akun = 1 golongan,
     * di-set admin saat approve (Filament), BUKAN toggle runtime.
     */
    public const GOLONGAN_UMUM   = 'umum';
    public const GOLONGAN_JASTIP = 'jastip';

    public const GOLONGAN_OPTIONS = [
        self::GOLONGAN_UMUM   => 'Umum',
        self::GOLONGAN_JASTIP => 'Jastip (Ojek/Travel/Charter/Toko)',
    ];

    protected $fillable = [
        'uuid',
        'referral_code',
        'upline_id',
        'nama',
        'email',
        'hp',
        'avatar',
        'fcm_token',
        'password',
        'otp_code',
        'otp_expired_at',
        'hp_verified_at',
        'last_login_at',
        'ktp_nik',
        'ktp_foto',
        'selfie_foto',
        'rating_avg',
        'total_order',
        'total_komisi_dibayar',
        'bonus_aktif',
        'bonus_expired_at',
        'bonus_matured_at',
        'bonus_matured_by',
        'status',
        'golongan',
        'is_online',
        'suspended_reason',
        'suspended_at',
        'rejection_reason',
        'verified_at',
        'verified_by',
        'lokasi_lat',
        'lokasi_lng',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'bonus_aktif'           => 'boolean',
            'is_online'             => 'boolean',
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
     * Resolve referral code ke upline_id. Case-insensitive.
     * Return null kalau kosong/invalid — KomisiPayoutService fallback ke systemUplineId.
     */
    public static function resolveUplineIdFromCode(?string $code): ?int
    {
        if (empty($code)) {
            return null;
        }
        $upline = self::where('referral_code', strtoupper(trim($code)))->first();
        return $upline?->id;
    }

    /**
     * Boot model — auto-generate UUID + referral_code saat record dibuat.
     */
    protected static function booted(): void
    {
        static::creating(function (self $zasha) {
            if (empty($zasha->uuid)) {
                $zasha->uuid = (string) Str::uuid();
            }
            if (empty($zasha->referral_code)) {
                $zasha->referral_code = self::generateUniqueReferralCode();
            }
        });

        // Auto-provisioning JastipToko (sub-tugas 2.2, case-2) — SENGAJA
        // TIDAK di-hook di static::created(). Alamat default (wajib untuk
        // isi alamat/lat/lng toko) baru dibuat SETELAH Zasha di dalam
        // transaction ZashaAuthController::register() (Zasha::create() dulu,
        // ZashaAlamat::create() belakangan) — jadi di titik static::created()
        // relasi alamatDefault selalu masih kosong untuk mitra BARU. Jalur
        // registrasi ditangani lewat ZashaAlamat::booted() (fires SETELAH
        // alamat tersimpan). Di sini cukup jalur "admin ubah golongan mitra
        // EXISTING" — mitra existing sudah pasti punya alamatDefault (wajib
        // diisi saat register), aman dipakai langsung.
        static::updated(function (self $zasha) {
            if ($zasha->wasChanged('golongan')) {
                self::provisionJastipTokoJikaPerlu($zasha);
            }
        });
    }

    /**
     * Buat JastipToko otomatis untuk mitra golongan jastip yang belum
     * punya toko — menghilangkan gerbang manual admin (sub-tugas 2.2,
     * lihat solution_and_problem/case-2-rencana-refactor-jastip.md).
     *
     * Dipanggil dari 2 jalur: Zasha::booted() (golongan berubah lewat
     * Filament) dan ZashaAlamat::booted() (alamat default baru tersimpan
     * saat registrasi) — SATU method supaya logic tidak duplikat.
     *
     * $alamat opsional — kalau tidak dikirim (jalur golongan berubah),
     * diambil dari alamatDefault() fresh dari DB.
     */
    public static function provisionJastipTokoJikaPerlu(self $zasha, ?ZashaAlamat $alamat = null): void
    {
        if ($zasha->golongan !== self::GOLONGAN_JASTIP) {
            return;
        }

        if ($zasha->jastipToko()->exists()) {
            return;
        }

        $alamat ??= $zasha->alamatDefault()->first();

        JastipToko::create([
            'zasha_id'            => $zasha->id,
            'nama_toko'           => 'Toko ' . $zasha->nama,
            'is_aktif'            => true,
            'boleh_kelola_produk' => true,
            'alamat'              => $alamat?->alamat,
            'lat'                 => $alamat?->lokasi_lat,
            'lng'                 => $alamat?->lokasi_lng,
        ]);
    }

    /**
     * Generate kode referral unik (uppercase alphanumeric). Loop sampai dapat
     * yang belum tabrakan di DB — collision probability nya sangat kecil
     * (62^8 ≈ 2.2 × 10^14), tapi loop tetap untuk safety absolut.
     */
    protected static function generateUniqueReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(self::REFERRAL_CODE_LENGTH));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    /**
     * Kategori yang dilayani mitra ini (pivot: kategori_zasha).
     */
    public function kategoris(): BelongsToMany
    {
        return $this->belongsToMany(Kategori::class, 'kategori_zasha');
    }

    /**
     * Admin (user Filament) yang melakukan verifikasi.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Upline (mitra yang ngundang). Null = tidak ada upline → fallback ke
     * Zasha id=1 (SystemZashaSeeder) saat payout di KomisiPayoutService.
     */
    public function upline(): BelongsTo
    {
        return $this->belongsTo(self::class, 'upline_id');
    }

    /**
     * Downlines — mitra yang daftar pakai referral_code mitra ini.
     */
    public function downlines(): HasMany
    {
        return $this->hasMany(self::class, 'upline_id');
    }

    /* =========================================================================
     | Multi-wallet helpers (bavix)
     | =======================================================================*/

    /**
     * Wallet KOMISI — penampung welcome bonus + referral payout inflow.
     * Auto-create di first access (idempotent — bavix unique by slug).
     */
    public function walletKomisi(): BavixWallet
    {
        return $this->getWallet(self::WALLET_KOMISI)
            ?? $this->createWallet([
                'name' => 'Komisi',
                'slug' => self::WALLET_KOMISI,
            ]);
    }

    /**
     * Wallet UTAMA — penampung topup Tokopay. Cap MAX_SALDO berlaku di sini.
     */
    public function walletUtama(): BavixWallet
    {
        return $this->getWallet(self::WALLET_UTAMA)
            ?? $this->createWallet([
                'name' => 'Utama',
                'slug' => self::WALLET_UTAMA,
            ]);
    }

    /**
     * Total saldo untuk DISPLAY (Flutter `saldo`, web header, Filament info).
     * Untuk LOGIC (cek cukup bayar komisi), pakai cek per-wallet — komisi
     * confirmPin no-split antar dompet.
     */
    public function saldoTotal(): float
    {
        return (float) $this->walletKomisi()->balanceFloat
             + (float) $this->walletUtama()->balanceFloat;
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
     * Toko jastip milik mitra ini (Fase 1: 1 mitra = 1 toko).
     */
    public function jastipToko(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(JastipToko::class, 'zasha_id');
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

    /**
     * True kalau verifikasi pernah ditolak dan belum upload ulang
     * (status masih pending + rejection_reason terisi, §5.3).
     */
    public function isRejected(): bool
    {
        return $this->isPending() && filled($this->rejection_reason);
    }

    public function isGolonganJastip(): bool
    {
        return $this->golongan === self::GOLONGAN_JASTIP;
    }

    public function isGolonganUmum(): bool
    {
        return $this->golongan !== self::GOLONGAN_JASTIP;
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
                'rejection_reason',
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
