<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Automatic, append-only stock history. Created only by App\Services\StockLedger. */
class StockLedgerEntry extends Model
{
    protected $fillable = ['item_id', 'posting_date', 'voucher_type', 'voucher_id', 'actual_qty', 'qty_after_transaction', 'is_cancelled'];

    protected function casts(): array
    {
        return ['posting_date' => 'date', 'is_cancelled' => 'boolean'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function voucher(): MorphTo
    {
        return $this->morphTo();
    }
}
