<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceLine extends Model
{
    protected $guarded = [];
    protected $casts = ['qty' => 'decimal:3', 'price' => 'decimal:4', 'discount' => 'decimal:2'];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function total(): float
    {
        return round((float) $this->qty * (float) $this->price - (float) $this->discount, 2);
    }
}
