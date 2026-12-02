<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const CACHE_KEY = 'settings';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, $default = null)
    {
        $settings = Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());

        return $settings[$key] ?? $default;
    }

    public static function setValue(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        // Overwrite rather than forget, so a concurrent reader can't re-cache the old rows
        Cache::forever(self::CACHE_KEY, static::pluck('value', 'key')->all());
    }

    public static function isEnabled(string $feature): bool
    {
        return (bool) static::getValue($feature . '_enabled', false);
    }
}
