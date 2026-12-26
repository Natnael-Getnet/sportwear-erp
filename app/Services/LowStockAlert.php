<?php

namespace App\Services;

use App\Models\Bin;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Low-stock messages to the owner's phone (Telegram):
 *  - itemsDropped(): right after a sale / stock change takes items to or below the threshold
 *  - dailySummary(): every evening (php artisan stock:low-summary, see routes/console.php)
 */
class LowStockAlert
{
    /** @param  array<int>  $itemIds */
    public static function itemsDropped(array $itemIds): void
    {
        $bins = Bin::with('item')->whereIn('item_id', $itemIds)->orderBy('actual_qty')->get();

        if ($bins->isNotEmpty()) {
            Telegram::send("⚠️ <b>Low stock</b>\n".self::lines($bins));
        }
    }

    /** @return bool false when nothing is low (no message sent) */
    public static function dailySummary(): bool
    {
        $threshold = Setting::lowStockThreshold();
        $bins = Bin::with('item')->where('actual_qty', '<=', $threshold)
            ->orderBy('actual_qty')->get()->filter(fn (Bin $bin) => ! $bin->item->disabled);

        if ($bins->isEmpty()) {
            return false;
        }

        $shown = $bins->take(40);
        $more = $bins->count() > 40 ? "\n…and ".($bins->count() - 40).' more' : '';

        return Telegram::send("📦 <b>Low stock today</b> ({$bins->count()} items at or below {$threshold})\n".self::lines($shown).$more);
    }

    /** @param  Collection<int, Bin>  $bins */
    private static function lines(Collection $bins): string
    {
        return $bins->map(fn (Bin $bin) => ($bin->actual_qty <= 0 ? '🔴' : '🟠')
            .' '.e($bin->item->item_name).' (<code>'.e($bin->item->item_code).'</code>): <b>'.$bin->actual_qty.'</b> left'
        )->implode("\n");
    }
}
