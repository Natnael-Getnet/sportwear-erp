<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseInvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['item_id', 'qty', 'rate', 'amount'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
