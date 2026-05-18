<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Model Order — entitas paling kritis di marketplace Zasha v5.
 *
 * Komisi 5% dihitung otomatis di Model::booted (creating hook).
 * Saat zasha "Ambil", komisi dipotong dari saldo zasha via OrderService::takeOrder.
 *
 * Aturan utama (lihat MASTER SPEC):
 *  - Tidak ada cancel setelah matching (§ 7.5)
 *  - Tag eksklusif 5 menit untuk booking ulang (§ 7.3)
 *  - Komisi hangus jika cancel/dispute (§ 4.2)
 *
 * @property int      $id
 * @property string   $uuid
 * @property int      $pelanggan_id
 * @property string   $kategori
 * @property ?string  $title
 * @property string   $deskripsi
 * @property ?array   $rincian
 * @property float    $budget
 * @property float    $komisi
 * @property ?float   $lokasi_lat
 * @property ?float   $lokasi_lng
 * @property string   $alamat
 * @property string   $metode_bayar
 * @property ?array   $metode_bayar_detail
 * @property string   $timeout_type        singkat|panjang
 * @property \Illuminate\Support\Carbon $timeout_at
 * @property ?int     $tag_zasha_id
 * @property ?\Illuminate\Support\Carbon $tag_expired_at
 * @property string   $status              pending|diambil|selesai|expired|cancelled
 * @property ?int     $zasha_id
 * @property ?\Illuminate\Support\Carbon $matched_at
 * @property string   $tier_required       1|2
 * @property bool     $is_fisik
 * @property bool     $is_malam
 * @property bool     $is_luar_kota
 * @property bool     $is_kategori_sensitif
 * @property ?\Illuminate\Support\Carbon $flagged_at
 * @property ?string  $flagged_reason
 * @property string   $moderation_status   clean|review|blocked
 */
class Order extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    /* =========================================================================
     | Konstanta bisnis
     | =======================================================================*/

    /** Persentase komisi Zasha.online (skin in the game, dipotong di depan). */
    public const KOMISI_PERCENT = 5;

    /** Durasi tag eksklusif booking ulang (menit). */
    public const TAG_EKSKLUSIF_MINUTES = 5;

    /** Batas timeout type "singkat" — 1 jam dalam detik. */
    public const TIMEOUT_SINGKAT_MAX = 3600;

    /** Batas timeout type "panjang" — 30 hari dalam detik. */
    public const TIMEOUT_PANJANG_MAX = 2_592_000;

    protected $fillable = [
        'uuid',
        'pelanggan_id',
        'kategori_id',
        'kategori',
        'title',
        'deskripsi',
        'rincian',
        'budget',
        'komisi',
        'lokasi_lat',
        'lokasi_lng',
        'alamat',
        'metode_bayar',
        'metode_bayar_detail',
        'timeout_type',
        'timeout_at',
        'tag_zasha_id',
        'tag_expired_at',
        'status',
        'zasha_id',
        'matched_at',
        'expired_at',
        'tier_required',
        'is_fisik',
        'is_malam',
        'is_luar_kota',
        'is_kategori_sensitif',
        'flagged_at',
        'flagged_reason',
        'moderation_status',
    ];

    protected function casts(): array
    {
        return [
            'lokasi_lat'          => 'float',
            'lokasi_lng'          => 'float',
            'budget'              => 'decimal:2',
            'komisi'              => 'decimal:2',
            'metode_bayar_detail' => 'array',
            'rincian'             => 'array',
            'timeout_at'          => 'datetime',
            'tag_expired_at'      => 'datetime',
            'matched_at'          => 'datetime',
            'expired_at'          => 'datetime',
            'flagged_at'          => 'datetime',
            'is_fisik'            => 'boolean',
            'is_malam'            => 'boolean',
            'is_luar_kota'        => 'boolean',
            'is_kategori_sensitif'=> 'boolean',
        ];
    }

    /* =========================================================================
     | Boot hooks
     | =======================================================================*/

    /**
     * - Auto-generate UUID saat creating
     * - Auto-calculate komisi = budget * 5 / 100 saat creating
     */
    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->uuid)) {
                $order->uuid = (string) Str::uuid();
            }

            // Komisi dihitung dari budget × 5%. Dibulatkan ke 2 desimal.
            $order->komisi = round(
                ((float) $order->budget) * self::KOMISI_PERCENT / 100,
                2
            );
        });
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    /**
     * Master kategori (nullable — order lama / free-form bisa null).
     * Dinamai `kategoriRef` agar tidak konflik dengan kolom string `kategori`
     * yang menyimpan snapshot nama saat order dibuat.
     */
    public function kategoriRef(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /** Zasha yang mengambil order. */
    public function zasha(): BelongsTo
    {
        return $this->belongsTo(Zasha::class, 'zasha_id');
    }

    /** Zasha yang di-tag eksklusif untuk booking ulang (5 menit). */
    public function tagZasha(): BelongsTo
    {
        return $this->belongsTo(Zasha::class, 'tag_zasha_id');
    }

    /** Semua rating yang terkait dengan order ini (max 2: dari pelanggan & zasha). */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /* =========================================================================
     | Helper status
     | =======================================================================*/

    public function isPending(): bool   { return $this->status === 'pending'; }
    public function isDiambil(): bool   { return $this->status === 'diambil'; }
    public function isSelesai(): bool   { return $this->status === 'selesai'; }
    public function isExpired(): bool   { return $this->status === 'expired'; }
    public function isCancelled(): bool { return $this->status === 'cancelled'; }

    /** Cek apakah waktu timeout sudah lewat (terlepas dari status DB). */
    public function isExpiredByTime(): bool
    {
        return $this->timeout_at !== null && $this->timeout_at->isPast();
    }

    /** Tag eksklusif masih berlaku (status pending + tag_expired_at di masa depan). */
    public function isTagAktif(): bool
    {
        return $this->status === 'pending'
            && $this->tag_zasha_id !== null
            && $this->tag_expired_at !== null
            && $this->tag_expired_at->isFuture();
    }

    /** Order layak diambil oleh zasha mana pun. */
    public function canBeTaken(): bool
    {
        return $this->isPending()
            && $this->moderation_status === 'clean'
            && ! $this->isExpiredByTime();
    }

    /** Warna badge status untuk Filament table. */
    public function getStatusColor(): string
    {
        return match ($this->status) {
            'pending'   => 'warning',
            'diambil'   => 'info',
            'selesai'   => 'success',
            'expired'   => 'gray',
            'cancelled' => 'danger',
            default     => 'gray',
        };
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', 'pending');
    }

    /** Pending + moderation clean + belum lewat timeout. */
    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('status', 'pending')
            ->where('moderation_status', 'clean')
            ->where('timeout_at', '>', now());
    }

    /**
     * Board view sesuai saldo zasha (lihat MASTER SPEC § 8.1):
     *  - Saldo < Rp 25.000 → top 10 order termahal hari itu (trigger topup)
     *  - Saldo ≥ Rp 25.000 → semua order available
     */
    public function scopeBoard(Builder $q, float $zashaSaldo): Builder
    {
        $q = $q->available();

        if ($zashaSaldo < Zasha::MIN_SALDO_BOARD) {
            $q->whereDate('created_at', today())
                ->orderByDesc('budget')
                ->limit(10);
        }

        return $q;
    }

    /** Order yang di-tag eksklusif untuk zasha tertentu (booking ulang). */
    public function scopeForTagZasha(Builder $q, int $zashaId): Builder
    {
        return $q->where('tag_zasha_id', $zashaId)
            ->where('tag_expired_at', '>', now());
    }

    /* =========================================================================
     | Activity log
     | =======================================================================*/

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'status',
                'zasha_id',
                'matched_at',
                'moderation_status',
                'flagged_reason',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('order');
    }
}
