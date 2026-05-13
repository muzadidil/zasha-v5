<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

/**
 * Model ModerationKeyword — keyword filter konten order (lapis 1 moderasi).
 *
 * Jenis:
 *  - blacklist : trigger BLOCK order otomatis
 *  - sensitif  : trigger TAG kategori sensitif (admin review)
 *
 * Cache: list keyword aktif di-cache 5 menit. Saat ada CRUD, model boot
 * hook akan flush cache otomatis (admin tidak perlu manual clear cache).
 *
 * @property int    $id
 * @property string $keyword
 * @property string $jenis      blacklist|sensitif
 * @property ?string $catatan
 * @property bool   $is_active
 * @property int    $urutan
 */
class ModerationKeyword extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const JENIS_BLACKLIST = 'blacklist';
    public const JENIS_SENSITIF  = 'sensitif';

    public const CACHE_KEY_PREFIX = 'moderasi.keywords.';

    protected $fillable = [
        'keyword',
        'jenis',
        'catatan',
        'is_active',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'urutan'    => 'integer',
        ];
    }

    /**
     * Auto-flush cache saat keyword di-create / update / delete agar
     * perubahan dari Filament langsung berlaku tanpa command manual.
     */
    protected static function booted(): void
    {
        static::saved(fn () => self::flushCache());
        static::deleted(fn () => self::flushCache());
        static::restored(fn () => self::flushCache());
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY_PREFIX.self::JENIS_BLACKLIST);
        Cache::forget(self::CACHE_KEY_PREFIX.self::JENIS_SENSITIF);
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeBlacklist(Builder $q): Builder
    {
        return $q->where('jenis', self::JENIS_BLACKLIST);
    }

    public function scopeSensitif(Builder $q): Builder
    {
        return $q->where('jenis', self::JENIS_SENSITIF);
    }
}
