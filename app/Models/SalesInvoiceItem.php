<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * rate = price before discount. A free item (gift / giveaway) has amount 0
 * but still takes the stock out.
 */
class SalesInvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['item_id', 'qty', 'rate', 'discount_percentage', 'is_free_item', 'amount'];

    protected function casts(): array
    {
        return ['is_free_item' => 'boolean', 'discount_percentage' => 'float'];
    }

    public static function amountFor(int $qty, float $rate, float $discountPercentage = 0, bool $isFreeItem = false): float
    {
        if ($isFreeItem) {
            return 0;
        }

        return round($qty * $rate * (1 - $discountPercentage / 100), 2);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
