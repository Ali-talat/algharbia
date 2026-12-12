<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Treasury extends Model
{
    protected $guarded = [];
    protected $casts = ['opening_balance' => 'decimal:2', 'active' => 'boolean'];

    public function transactions()
    {
        return $this->hasMany(TreasuryTransaction::class);
    }

    public function balance(): float
    {
        $in = (float) $this->transactions()->where('direction', 'in')->sum('amount');
        $out = (float) $this->transactions()->where('direction', 'out')->sum('amount');

        return round((float) $this->opening_balance + $in - $out, 2);
    }

    public function label(): string
    {
        return $this->name.' ('.$this->code.')';
    }
}
