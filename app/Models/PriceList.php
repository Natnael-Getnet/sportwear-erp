<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceList extends Model
{
    protected $fillable = ['name', 'buying', 'selling'];

    protected function casts(): array
    {
        return ['buying' => 'boolean', 'selling' => 'boolean'];
    }
}
