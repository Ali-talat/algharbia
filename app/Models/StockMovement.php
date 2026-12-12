<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date:Y-m-d', 'qty' => 'decimal:3'];

    public function reversals()
    {
        return $this->hasMany(self::class, 'reversal_of');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
}
