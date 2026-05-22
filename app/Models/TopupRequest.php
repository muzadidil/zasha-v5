<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Model TopupRequest — request topup saldo komisi Zasha via Tokopay QRIS.
 *
 * State: pending → paid (via webhook auto-deposit ATAU admin Approve manual)
 *                ↘ failed (gagal bayar / di-Reject saat masih pending)
 *                ↘ expired (timeout sebelum bayar)
 *        paid    → reversed (di-Reject admin setelah paid — antisipasi
 *                  chargeback/nakal, saldo ditarik kembali via TopupService::reversePaid)
 *
 * Kolom `status` di DB bertipe string (bukan enum) → tambah state baru
 * tidak perlu migration.
 *
 * @property int     $id
 * @property string  $reference_id
 * @property int     $zasha_id
 * @property float   $amount
 * @property string  $provider
 * @property ?string $provider_ref
 * @property ?array  $provider_payload
 * @property ?string $payment_url
 * @property string  $status             pending|paid|failed|expired|reversed
 * @property ?\Illuminate\Support\Carbon $expired_at
 * @property ?\Illuminate\Support\Carbon $paid_at
 * @property ?\Illuminate\Support\Carbon $failed_at
 * @property ?string $failed_reason      Juga dipakai untuk alasan reverse (audit)
 */
class TopupRequest extends Model
{
    use HasFactory;
    use LogsActivity;

    /* =========================================================================
     | Konstanta
     | =======================================================================*/

    public const STATUS_PENDING  = 'pending';
    public const STATUS_PAID     = 'paid';
    public const STATUS_FAILED   = 'failed';
    public const STATUS_EXPIRED  = 'expired';
    public const STATUS_REVERSED = 'reversed';

    /** Minimum topup (MASTER SPEC § 4.3). */
    public const MIN_AMOUNT = 10000;

    /** Maximum saldo akumulatif zasha (MASTER SPEC § 4.3). */
    public const MAX_SALDO = 1000000;

    /** Default TTL request topup (menit). */
    public const DEFAULT_TTL_MINUTES = 30;

    public const PROVIDER_TOKOPAY = 'tokopay';

    protected $fillable = [
        'reference_id',
        'zasha_id',
        'amount',
        'provider',
        'provider_ref',
        'provider_payload',
        'payment_url',
        'qr_link',
        'status',
        'expired_at',
        'paid_at',
        'failed_at',
        'failed_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount'           => 'decimal:2',
            'provider_payload' => 'array',
            'expired_at'       => 'datetime',
            'paid_at'          => 'datetime',
            'failed_at'        => 'datetime',
        ];
    }

    /**
     * Auto-generate reference_id saat creating.
     */
    protected static function booted(): void
    {
        static::creating(function (self $topup) {
            if (empty($topup->reference_id)) {
                $topup->reference_id = (string) Str::uuid();
            }
        });
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function zasha(): BelongsTo
    {
        return $this->belongsTo(Zasha::class);
    }

    /* =========================================================================
     | Helper status
     | =======================================================================*/

    public function isPending(): bool  { return $this->status === self::STATUS_PENDING; }
    public function isPaid(): bool     { return $this->status === self::STATUS_PAID; }
    public function isFailed(): bool   { return $this->status === self::STATUS_FAILED; }
    public function isExpired(): bool  { return $this->status === self::STATUS_EXPIRED; }
    public function isReversed(): bool { return $this->status === self::STATUS_REVERSED; }

    /** Sudah lewat expired_at tapi masih status pending. */
    public function isExpiredByTime(): bool
    {
        return $this->isPending()
            && $this->expired_at !== null
            && $this->expired_at->isPast();
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PENDING);
    }

    public function scopePaid(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PAID);
    }

    public function scopeReversed(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_REVERSED);
    }

    public function scopeForZasha(Builder $q, int $zashaId): Builder
    {
        return $q->where('zasha_id', $zashaId);
    }

    /* =========================================================================
     | Activity log
     | =======================================================================*/

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'provider_ref', 'paid_at', 'failed_at', 'failed_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('topup');
    }
}
