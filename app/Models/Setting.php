<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key/value settings, changed by the admin on the Settings page.
 *
 *   Setting::get('telegram_chat_id')
 *   Setting::put('low_stock_threshold', 5)
 *   Setting::lowStockThreshold()   // 5 unless the admin changed it
 */
class Setting extends Model
{
    public const DEFAULT_LOW_STOCK_THRESHOLD = 5;

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::whereKey($key)->value('value') ?? $default;
    }

    public static function put(string $key, string|int|null $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
    }

    /** Items at or below this qty count as "low stock". */
    public static function lowStockThreshold(): int
    {
        return (int) static::get('low_stock_threshold', (string) self::DEFAULT_LOW_STOCK_THRESHOLD);
    }
}
