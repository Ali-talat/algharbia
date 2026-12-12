<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreasuryTransaction extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date:Y-m-d', 'amount' => 'decimal:2'];

    public function reversals()
    {
        return $this->hasMany(self::class, 'reversal_of');
    }

    public function treasury()
    {
        return $this->belongsTo(Treasury::class);
    }
}
