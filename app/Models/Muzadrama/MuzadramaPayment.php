<?php

namespace App\Models\Muzadrama;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * VIP package purchase record, paid via Tokopay QRIS.
 *
 * `reference_id` is the global payment reference shared with Tokopay. It MUST
 * start with "VIP-" so TokopayWebhookController can route callbacks to this
 * module (the existing Zasha topup path uses bare UUIDs without a prefix).
 *
 * The "VIP-" prefix + UUID is auto-generated on creating, mirroring the
 * TopupRequest convention.
 *
 * Status flow: pending → paid (extends VIP membership)
 *                       ↘ failed | expired (no membership change)
 *
 * @property int                                $id
 * @property int                                $telegram_id
 * @property string                             $reference_id
 * @property ?string                            $provider_ref
 * @property ?string                            $payment_url
 * @property int                                $paket_hari
 * @property float                              $amount
 * @property string                             $status
 * @property ?\Illuminate\Support\Carbon        $paid_at
 * @property ?\Illuminate\Support\Carbon        $expired_at
 * @property ?array                             $meta
 */
class MuzadramaPayment extends Model
{
    use HasFactory;

    /* =========================================================================
     | Constants
     | =======================================================================*/

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID    = 'paid';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_FAILED  = 'failed';

    /** Reference ID prefix — used by Tokopay webhook to route callbacks. */
    public const REF_PREFIX = 'VIP-';

    /**
     * VIP package price list — single source of truth.
     *
     * Shape: [duration_days => price_rupiah]. Prices are fixed (no random
     * variance) so the buyer always sees the same nominal across the bot,
     * webhook, and audit log.
     *
     * MuzadramaVipService::createPayment validates the caller's (paketHari,
     * amount) pair against this map and rejects mismatches.
     */
    public const PAKET = [
        1  => 1500,
        7  => 10000,
        30 => 30000,
        60 => 50000,
    ];

    /**
     * Look up the canonical amount for a package duration.
     * Returns null if the duration is not a valid package.
     */
    public static function paketAmount(int $hari): ?int
    {
        return self::PAKET[$hari] ?? null;
    }

    protected $table = 'muzadrama_payments';

    /**
     * Default attribute values — mirror DB column defaults so freshly
     * created models behave correctly before being reloaded from DB.
     */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected $fillable = [
        'telegram_id',
        'reference_id',
        'provider_ref',
        'payment_url',
        'paket_hari',
        'amount',
        'status',
        'paid_at',
        'expired_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'telegram_id' => 'integer',
            'paket_hari'  => 'integer',
            'amount'      => 'decimal:0',
            'meta'        => 'array',
            'paid_at'     => 'datetime',
            'expired_at'  => 'datetime',
        ];
    }

    /**
     * Auto-generate "VIP-{uuid}" reference on creating.
     * Mirrors TopupRequest::booted convention.
     */
    protected static function booted(): void
    {
        static::creating(function (self $payment) {
            if (empty($payment->reference_id)) {
                $payment->reference_id = self::REF_PREFIX . (string) Str::uuid();
            }
        });
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    public function isPending(): bool { return $this->status === self::STATUS_PENDING; }
    public function isPaid(): bool    { return $this->status === self::STATUS_PAID; }
    public function isFailed(): bool  { return $this->status === self::STATUS_FAILED; }
    public function isExpired(): bool { return $this->status === self::STATUS_EXPIRED; }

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

    public function scopeForTelegram(Builder $q, int $telegramId): Builder
    {
        return $q->where('telegram_id', $telegramId);
    }
}
