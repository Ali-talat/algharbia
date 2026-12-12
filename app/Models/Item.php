<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $guarded = [];
    protected $casts = ['min_qty' => 'decimal:3', 'active' => 'boolean'];

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function label(): string
    {
        return $this->name.' ('.$this->code.')';
    }
}
