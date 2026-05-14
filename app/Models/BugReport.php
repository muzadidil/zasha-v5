<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Bug report — laporan issue teknis dari user atau admin.
 *
 * Beda dengan Report (moderasi antar user): BugReport untuk masalah aplikasi
 * (error, UI rusak, fitur tidak jalan, dst). Tidak ada target_id karena
 * fokusnya adalah bug aplikasi, bukan konten user lain.
 *
 * @property int      $id
 * @property string   $uuid
 * @property ?string  $reporter_type    pelanggan|zasha|admin|anonim
 * @property ?int     $reporter_id
 * @property ?string  $reporter_name
 * @property ?string  $reporter_contact
 * @property string   $title
 * @property string   $deskripsi
 * @property string   $severity         low|medium|high|critical
 * @property string   $kategori         ui|fungsionalitas|performa|keamanan|lainnya
 * @property ?string  $url
 * @property ?string  $browser
 * @property ?string  $screenshot_path
 * @property string   $status           open|in_progress|resolved|wontfix
 * @property ?string  $catatan_admin
 * @property ?int     $handled_by
 * @property ?\Illuminate\Support\Carbon $handled_at
 */
class BugReport extends Model
{
    use HasFactory;
    use SoftDeletes;

    /* =========================================================================
     | Konstanta
     | =======================================================================*/

    public const SEVERITY_LOW      = 'low';
    public const SEVERITY_MEDIUM   = 'medium';
    public const SEVERITY_HIGH     = 'high';
    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITIES = [
        self::SEVERITY_LOW, self::SEVERITY_MEDIUM,
        self::SEVERITY_HIGH, self::SEVERITY_CRITICAL,
    ];

    public const KATEGORI_UI             = 'ui';
    public const KATEGORI_FUNGSIONALITAS = 'fungsionalitas';
    public const KATEGORI_PERFORMA       = 'performa';
    public const KATEGORI_KEAMANAN       = 'keamanan';
    public const KATEGORI_LAINNYA        = 'lainnya';

    public const KATEGORIS = [
        self::KATEGORI_UI, self::KATEGORI_FUNGSIONALITAS,
        self::KATEGORI_PERFORMA, self::KATEGORI_KEAMANAN, self::KATEGORI_LAINNYA,
    ];

    public const STATUS_OPEN        = 'open';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_RESOLVED    = 'resolved';
    public const STATUS_WONTFIX     = 'wontfix';

    public const STATUSES = [
        self::STATUS_OPEN, self::STATUS_IN_PROGRESS,
        self::STATUS_RESOLVED, self::STATUS_WONTFIX,
    ];

    public const REPORTER_PELANGGAN = 'pelanggan';
    public const REPORTER_ZASHA     = 'zasha';
    public const REPORTER_ADMIN     = 'admin';
    public const REPORTER_ANONIM    = 'anonim';

    /* =========================================================================
     | Eloquent setup
     | =======================================================================*/

    protected $fillable = [
        'uuid',
        'reporter_type', 'reporter_id', 'reporter_name', 'reporter_contact',
        'title', 'deskripsi',
        'severity', 'kategori',
        'url', 'browser', 'screenshot_path',
        'status', 'catatan_admin',
        'handled_by', 'handled_at',
    ];

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $bug) {
            if (empty($bug->uuid)) {
                $bug->uuid = (string) Str::uuid();
            }
        });
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    /** Admin yang handle (FK ke users.id). */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', [self::STATUS_OPEN, self::STATUS_IN_PROGRESS]);
    }

    public function scopeCritical(Builder $q): Builder
    {
        return $q->whereIn('severity', [self::SEVERITY_HIGH, self::SEVERITY_CRITICAL]);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    public function isOpen(): bool        { return $this->status === self::STATUS_OPEN; }
    public function isInProgress(): bool  { return $this->status === self::STATUS_IN_PROGRESS; }
    public function isResolved(): bool    { return $this->status === self::STATUS_RESOLVED; }
    public function isWontfix(): bool     { return $this->status === self::STATUS_WONTFIX; }

    public function getSeverityColor(): string
    {
        return match ($this->severity) {
            self::SEVERITY_CRITICAL => 'danger',
            self::SEVERITY_HIGH     => 'warning',
            self::SEVERITY_MEDIUM   => 'info',
            default                 => 'gray',
        };
    }

    public function getStatusColor(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN        => 'warning',
            self::STATUS_IN_PROGRESS => 'info',
            self::STATUS_RESOLVED    => 'success',
            self::STATUS_WONTFIX     => 'gray',
            default                  => 'gray',
        };
    }
}
