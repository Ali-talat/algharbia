<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Party extends Model
{
    protected $guarded = [];
    protected $casts = ['opening_balance' => 'decimal:2', 'active' => 'boolean'];

    public function label(): string
    {
        return $this->name.' ('.$this->code.')';
    }
}
