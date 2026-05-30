<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Model OrderOffer — tawaran mitra untuk order bidding.
 *
 * Aturan (Tahap A Bidding):
 *  - 1 mitra max 1 offer per order (unique constraint DB)
 *  - harga_tawar ≥ orders.harga_ajuan (validated di BiddingService)
 *  - State: pending → accepted (1 winner) atau rejected (sisanya saat
 *    pelanggan accept offer lain, ATAU order batal/expired)
 *
 * @property int     $id
 * @property int     $order_id
 * @property int     $zasha_id
 * @property int     $harga_tawar
 * @property string  $status         pending|accepted|rejected
 * @property ?\Illuminate\Support\Carbon $accepted_at
 * @property ?\Illuminate\Support\Carbon $rejected_at
 */
class OrderOffer extends Model
{
    use HasFactory;
    use LogsActivity;

    public const STATUS_PENDING  = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'order_id',
        'zasha_id',
        'harga_tawar',
        'lokasi_lat',
        'lokasi_lng',
        'status',
        'accepted_at',
        'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'harga_tawar' => 'integer',
            'lokasi_lat'  => 'float',
            'lokasi_lng'  => 'float',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function zasha(): BelongsTo
    {
        return $this->belongsTo(Zasha::class);
    }

    /* =========================================================================
     | Helper status
     | =======================================================================*/

    public function isPending(): bool  { return $this->status === self::STATUS_PENDING; }
    public function isAccepted(): bool { return $this->status === self::STATUS_ACCEPTED; }
    public function isRejected(): bool { return $this->status === self::STATUS_REJECTED; }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PENDING);
    }

    public function scopeAccepted(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_ACCEPTED);
    }

    public function scopeRejected(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_REJECTED);
    }

    public function scopeForOrder(Builder $q, int $orderId): Builder
    {
        return $q->where('order_id', $orderId);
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
            ->logOnly(['status', 'harga_tawar', 'accepted_at', 'rejected_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('order_offer');
    }
}
