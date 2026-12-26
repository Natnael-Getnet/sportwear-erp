<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Current stock balance of one item. Updated only by App\Services\StockLedger. */
class Bin extends Model
{
    protected $fillable = ['item_id', 'actual_qty'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
