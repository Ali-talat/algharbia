<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transfer extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date:Y-m-d', 'amount' => 'decimal:2'];

    public function from()
    {
        return $this->belongsTo(Treasury::class, 'from_treasury_id');
    }

    public function to()
    {
        return $this->belongsTo(Treasury::class, 'to_treasury_id');
    }
}
