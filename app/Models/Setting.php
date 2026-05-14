<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key-value setting store. Dipakai untuk konfigurasi runtime yang admin
 * bisa edit via UI tanpa redeploy: Tokopay credentials, Google Maps API
 * key, Firebase config, dll.
 *
 * Cache: get() pakai Cache::rememberForever (auto-flush via boot hooks).
 *
 * Penggunaan:
 *   Setting::get('tokopay.merchant_id', 'fallback-default');
 *   Setting::put('tokopay.merchant_id', 'new-value');
 *   Setting::group('tokopay');  // semua key di grup 'tokopay'
 */
class Setting extends Model
{
    public const CACHE_PREFIX = 'setting:';
    public const CACHE_GROUP_PREFIX = 'setting:group:';

    protected $fillable = [
        'key', 'value', 'type', 'group', 'label', 'description', 'is_secret', 'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
        ];
    }

    /* =========================================================================
     | Helper static (akses runtime tanpa hit DB tiap kali)
     | =======================================================================*/

    /**
     * Ambil value setting by key dengan cache. Kalau tidak ada, return default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = Cache::rememberForever(self::CACHE_PREFIX.$key, function () use ($key) {
            return static::query()->where('key', $key)->value('value');
        });

        return $value !== null && $value !== '' ? $value : $default;
    }

    /**
     * Set value setting + flush cache.
     */
    public static function put(string $key, mixed $value): void
    {
        static::query()->where('key', $key)->update(['value' => $value]);
        Cache::forget(self::CACHE_PREFIX.$key);
        // Flush group cache juga (kita tidak tahu group key ini ada di mana)
        $row = static::query()->where('key', $key)->first(['group']);
        if ($row) {
            Cache::forget(self::CACHE_GROUP_PREFIX.$row->group);
        }
    }

    /**
     * Ambil semua setting di group tertentu (sebagai array key→value).
     *
     * @return array<string,mixed>
     */
    public static function group(string $group): array
    {
        return Cache::rememberForever(self::CACHE_GROUP_PREFIX.$group, function () use ($group) {
            return static::query()
                ->where('group', $group)
                ->orderBy('urutan')
                ->pluck('value', 'key')
                ->toArray();
        });
    }

    /**
     * Flush semua cache setting (manual reset).
     */
    public static function flushCache(): void
    {
        foreach (static::query()->pluck('key', 'group') as $group => $keyDoesntMatter) {
            // Iterate to clear both individual + group cache
        }
        foreach (static::query()->select('key', 'group')->get() as $row) {
            Cache::forget(self::CACHE_PREFIX.$row->key);
            Cache::forget(self::CACHE_GROUP_PREFIX.$row->group);
        }
    }

    /* =========================================================================
     | Boot hooks — auto-flush cache saat record berubah
     | =======================================================================*/

    protected static function booted(): void
    {
        static::saved(function (self $setting) {
            Cache::forget(self::CACHE_PREFIX.$setting->key);
            Cache::forget(self::CACHE_GROUP_PREFIX.$setting->group);
        });

        static::deleted(function (self $setting) {
            Cache::forget(self::CACHE_PREFIX.$setting->key);
            Cache::forget(self::CACHE_GROUP_PREFIX.$setting->group);
        });
    }
}
