<?php

namespace App\Models\Muzadrama;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Active VIP membership per Telegram user.
 *
 * One row per telegram_id. `expired_at` in the future = access granted.
 * Extending a membership (renewal) updates the same row in-place via
 * MuzadramaVipService::markPaid.
 *
 * @property int                                  $id
 * @property int                                  $telegram_id
 * @property \Illuminate\Support\Carbon           $expired_at
 */
class MuzadramaVip extends Model
{
    use HasFactory;

    protected $table = 'muzadrama_vips';

    protected $fillable = [
        'telegram_id',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'telegram_id' => 'integer',
            'expired_at'  => 'datetime',
        ];
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    /** Membership is currently active (expired_at in the future). */
    public function isActive(): bool
    {
        return $this->expired_at !== null && $this->expired_at->isFuture();
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('expired_at', '>', now());
    }

    public function scopeForTelegram(Builder $q, int $telegramId): Builder
    {
        return $q->where('telegram_id', $telegramId);
    }
}
