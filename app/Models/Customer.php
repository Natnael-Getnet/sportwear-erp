<?php

namespace App\Models;

use App\Models\Concerns\HasDefault;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasDefault;

    protected $fillable = ['customer_name', 'mobile_no', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }
}
