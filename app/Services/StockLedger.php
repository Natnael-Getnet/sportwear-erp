<?php

namespace App\Services;

use App\Models\Bin;
use App\Models\Item;
use App\Models\Setting;
use App\Models\StockLedgerEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

/**
 * The ONLY place that changes stock.
 * Every change writes a Stock Ledger Entry and updates the item's Bin.
 * Call it inside a DB::transaction().
 *
 * When an item drops from above the low-stock threshold to at/below it, the owner
 * gets a Telegram alert (sent after the save is committed and the page has loaded).
 */
class StockLedger
{
    /**
     * Post stock movements for a submitted voucher.
     *
     * @param  array<int,int>  $changes  [item_id => qty change (+ in, - out)]
     */
    public static function post(Model $voucher, array $changes, bool $isCancelled = false): void
    {
        $threshold = Setting::lowStockThreshold();
        $droppedToLow = [];

        foreach ($changes as $itemId => $qty) {
            if ($qty == 0) {
                continue;
            }

            $bin = Bin::firstOrCreate(['item_id' => $itemId]);
            $bin = Bin::whereKey($bin->id)->lockForUpdate()->first();
            $newQty = $bin->actual_qty + $qty;

            if ($newQty < 0) {
                $item = Item::find($itemId);
                throw ValidationException::withMessages([
                    'stock' => "Not enough stock for {$item->item_code}: available {$bin->actual_qty}, needed ".abs($qty).'.',
                ]);
            }

            StockLedgerEntry::create([
                'item_id' => $itemId,
                'posting_date' => $voucher->posting_date,
                'voucher_type' => $voucher->getMorphClass(),
                'voucher_id' => $voucher->getKey(),
                'actual_qty' => $qty,
                'qty_after_transaction' => $newQty,
                'is_cancelled' => $isCancelled,
            ]);

            if ($bin->actual_qty > $threshold && $newQty <= $threshold) {
                $droppedToLow[] = $itemId;
            }

            $bin->update(['actual_qty' => $newQty]);
        }

        if ($droppedToLow) {
            DB::afterCommit(fn () => defer(fn () => LowStockAlert::itemsDropped($droppedToLow)));
        }
    }

    /** Cancel a voucher: mark its entries cancelled and add reversing entries (like ERPNext). */
    public static function cancel(Model $voucher): void
    {
        $entries = $voucher->stockLedgerEntries()->where('is_cancelled', false)->get();

        $reverse = [];
        foreach ($entries as $entry) {
            $reverse[$entry->item_id] = ($reverse[$entry->item_id] ?? 0) - $entry->actual_qty;
        }

        $voucher->stockLedgerEntries()->update(['is_cancelled' => true]);
        self::post($voucher, $reverse, isCancelled: true);
    }

    /** Sum qty per item from child rows: [item_id => qty]. */
    public static function qtyByItem(iterable $rows, int $sign = 1): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[$row->item_id] = ($out[$row->item_id] ?? 0) + $sign * $row->qty;
        }

        return $out;
    }
}
