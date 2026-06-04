<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = [
        'order_id',
        'sender_type',
        'sender_id',
        'message',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Resolve sender model berdasarkan sender_type.
     * sender_type='pelanggan' → Pelanggan, sender_type='mitra' → Zasha.
     */
    public function getSenderAttribute(): Pelanggan|Zasha|null
    {
        if ($this->sender_type === 'pelanggan') {
            return Pelanggan::find($this->sender_id);
        }

        return Zasha::find($this->sender_id);
    }

    public function scopeForOrder(Builder $query, int $orderId): Builder
    {
        return $query->where('order_id', $orderId);
    }
}
