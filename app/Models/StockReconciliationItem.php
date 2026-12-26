<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReconciliationItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['item_id', 'qty', 'current_qty'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
