<?php

namespace App\Models;

use App\Models\Concerns\HasDocStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockReconciliation extends Model
{
    use HasDocStatus;

    const PREFIX = 'SR';

    protected $fillable = ['posting_date', 'remarks', 'owner_id'];

    protected function casts(): array
    {
        return ['posting_date' => 'date', 'docstatus' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockReconciliationItem::class);
    }
}
