<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Editable site text stored as key → value. Read through `get()`, which
 * caches all settings; saving clears the cache.
 */
class SiteSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'site_settings';

    /** Default text used until someone edits it in the admin. */
    public const DEFAULTS = [
        'history.title' => 'A Legacy of Faith',
        'history.description' => "From humble beginnings to a thriving community of believers, our story is one of God's faithfulness and grace.",
        'history.story' => '',
    ];

    public static function get(string $key): ?string
    {
        $all = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());

        return array_key_exists($key, $all) ? $all[$key] : (self::DEFAULTS[$key] ?? null);
    }

    /** @param array<string, string|null> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, string|null> Values for keys starting with "$prefix." without the prefix. */
    public static function group(string $prefix): array
    {
        $out = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            if (str_starts_with($key, $prefix.'.')) {
                $out[substr($key, strlen($prefix) + 1)] = self::get($key);
            }
        }

        return $out;
    }
}
