<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Model Rating
 *
 * Rating dua arah antara Pelanggan ↔ Zasha untuk satu order yang sudah selesai.
 * Tabel pakai enum from_type/to_type (polymorphic-like) karena hanya 2 entitas
 * yang fix — lebih cepat di-index daripada morphs.
 *
 * @property int     $id
 * @property int     $order_id
 * @property string  $from_type   pelanggan|zasha
 * @property int     $from_id
 * @property string  $to_type     pelanggan|zasha
 * @property int     $to_id
 * @property int     $bintang     1..5
 * @property ?string $komentar
 */
class Rating extends Model
{
    use HasFactory;
    use LogsActivity;

    /* =========================================================================
     | Konstanta arah rating
     | =======================================================================*/

    public const FROM_PELANGGAN = 'pelanggan';
    public const FROM_ZASHA     = 'zasha';
    public const TO_PELANGGAN   = 'pelanggan';
    public const TO_ZASHA       = 'zasha';

    /** Bintang min/max (validasi sumber kebenaran). */
    public const BINTANG_MIN = 1;
    public const BINTANG_MAX = 5;

    protected $fillable = [
        'order_id',
        'from_type',
        'from_id',
        'to_type',
        'to_id',
        'bintang',
        'komentar',
    ];

    protected function casts(): array
    {
        return [
            'bintang' => 'integer',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Penilai (Pelanggan atau Zasha) — pseudo-polymorphic.
     * Dipanggil sebagai method (bukan relation), karena dari_type bisa
     * Pelanggan atau Zasha (bukan satu class konsisten).
     */
    public function fromUser(): ?Model
    {
        return match ($this->from_type) {
            self::FROM_PELANGGAN => Pelanggan::find($this->from_id),
            self::FROM_ZASHA     => Zasha::find($this->from_id),
            default              => null,
        };
    }

    public function toUser(): ?Model
    {
        return match ($this->to_type) {
            self::TO_PELANGGAN => Pelanggan::find($this->to_id),
            self::TO_ZASHA     => Zasha::find($this->to_id),
            default            => null,
        };
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeFromPelanggan(Builder $q): Builder
    {
        return $q->where('from_type', self::FROM_PELANGGAN);
    }

    public function scopeFromZasha(Builder $q): Builder
    {
        return $q->where('from_type', self::FROM_ZASHA);
    }

    public function scopeToZasha(Builder $q, int $zashaId): Builder
    {
        return $q->where('to_type', self::TO_ZASHA)->where('to_id', $zashaId);
    }

    public function scopeToPelanggan(Builder $q, int $pelangganId): Builder
    {
        return $q->where('to_type', self::TO_PELANGGAN)->where('to_id', $pelangganId);
    }

    /* =========================================================================
     | Activity log
     | =======================================================================*/

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['order_id', 'from_type', 'from_id', 'to_type', 'to_id', 'bintang'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('rating');
    }
}
