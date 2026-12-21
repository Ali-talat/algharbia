<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Party extends Model
{
    protected $guarded = [];
    protected $casts = ['opening_balance' => 'decimal:2', 'active' => 'boolean'];

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function label(): string
    {
        return $this->name.' ('.$this->code.')';
    }
}
