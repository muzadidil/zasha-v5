<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * NotifikasiZasha — mirror Notifikasi (pelanggan) untuk side mitra.
 *
 * Di-persist via listener saat event NotifikasiBaruZasha fired
 * (see AppServiceProvider::boot). UI list di /mitra/notifikasi,
 * badge unread di navbar mitra.
 */
class NotifikasiZasha extends Model
{
    protected $fillable = ['zasha_id', 'type', 'title', 'body', 'url', 'read_at'];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function zasha(): BelongsTo
    {
        return $this->belongsTo(Zasha::class);
    }

    public function isUnread(): bool
    {
        return is_null($this->read_at);
    }

    public function markAsRead(): void
    {
        if ($this->isUnread()) {
            $this->update(['read_at' => now()]);
        }
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }
}
