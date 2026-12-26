<?php

namespace App\Models;

use App\Models\Concerns\HasDocStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoice extends Model
{
    use HasDocStatus;

    const PREFIX = 'SINV';

    protected $fillable = ['customer_id', 'posting_date', 'total', 'discount_amount', 'grand_total', 'remarks', 'owner_id'];

    protected function casts(): array
    {
        return ['posting_date' => 'date', 'docstatus' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class);
    }
}
