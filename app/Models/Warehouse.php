<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $guarded = [];
    protected $casts = ['is_trade' => 'boolean', 'active' => 'boolean'];

    public function label(): string
    {
        return $this->name.' ('.$this->code.')';
    }
}
