<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Model Report — lapis 3 moderasi (laporan pelanggaran).
 *
 * Polymorphic-like dengan enum, sama seperti Rating:
 *  - reporter (pelanggan|zasha)
 *  - target   (order|rating|pelanggan|zasha)
 *
 * @property int     $id
 * @property string  $reporter_type  pelanggan|zasha
 * @property int     $reporter_id
 * @property string  $target_type    order|rating|pelanggan|zasha
 * @property int     $target_id
 * @property string  $kategori
 * @property string  $deskripsi
 * @property string  $status         pending|resolved|dismissed
 * @property ?string $resolusi
 * @property ?int    $resolved_by
 * @property ?\Illuminate\Support\Carbon $resolved_at
 */
class Report extends Model
{
    use HasFactory;
    use LogsActivity;

    /* =========================================================================
     | Konstanta
     | =======================================================================*/

    public const REPORTER_PELANGGAN = 'pelanggan';
    public const REPORTER_ZASHA     = 'zasha';

    public const TARGET_ORDER     = 'order';
    public const TARGET_RATING    = 'rating';
    public const TARGET_PELANGGAN = 'pelanggan';
    public const TARGET_ZASHA     = 'zasha';

    public const KATEGORI_VALID = [
        'spam',
        'penipuan',
        'pelecehan',
        'konten_terlarang',
        'rating_palsu',
        'lainnya',
    ];

    public const STATUS_PENDING   = 'pending';
    public const STATUS_RESOLVED  = 'resolved';
    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'reporter_type',
        'reporter_id',
        'target_type',
        'target_id',
        'kategori',
        'deskripsi',
        'status',
        'resolusi',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** Polymorphic-like resolver: kembalikan model pelapor (Pelanggan/Zasha). */
    public function reporter(): ?Model
    {
        return match ($this->reporter_type) {
            self::REPORTER_PELANGGAN => Pelanggan::find($this->reporter_id),
            self::REPORTER_ZASHA     => Zasha::find($this->reporter_id),
            default                  => null,
        };
    }

    /** Polymorphic-like resolver: kembalikan model target. */
    public function target(): ?Model
    {
        return match ($this->target_type) {
            self::TARGET_ORDER     => Order::find($this->target_id),
            self::TARGET_RATING    => Rating::find($this->target_id),
            self::TARGET_PELANGGAN => Pelanggan::find($this->target_id),
            self::TARGET_ZASHA     => Zasha::find($this->target_id),
            default                => null,
        };
    }

    /* =========================================================================
     | Helper status
     | =======================================================================*/

    public function isPending(): bool   { return $this->status === self::STATUS_PENDING; }
    public function isResolved(): bool  { return $this->status === self::STATUS_RESOLVED; }
    public function isDismissed(): bool { return $this->status === self::STATUS_DISMISSED; }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PENDING);
    }

    public function scopeForTarget(Builder $q, string $type, int $id): Builder
    {
        return $q->where('target_type', $type)->where('target_id', $id);
    }

    public function scopeByReporter(Builder $q, string $type, int $id): Builder
    {
        return $q->where('reporter_type', $type)->where('reporter_id', $id);
    }

    /* =========================================================================
     | Activity log
     | =======================================================================*/

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'resolusi', 'resolved_by', 'resolved_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('report');
    }
}
