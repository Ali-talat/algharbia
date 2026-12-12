<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public const TYPES = [
        'purchase' => ['list' => 'فواتير المشتريات', 'one' => 'فاتورة شراء', 'side' => 'purchases'],
        'preturn' => ['list' => 'مردود المشتريات', 'one' => 'مردود مشتريات', 'side' => 'purchases'],
        'pdebit' => ['list' => 'إشعارات الخصم على المشتريات', 'one' => 'إشعار خصم مشتريات', 'side' => 'purchases'],
        'sale' => ['list' => 'فواتير المبيعات', 'one' => 'فاتورة بيع', 'side' => 'sales'],
        'sreturn' => ['list' => 'مردود المبيعات', 'one' => 'مردود مبيعات', 'side' => 'sales'],
        'scredit' => ['list' => 'إشعارات الخصم على المبيعات', 'one' => 'إشعار خصم مبيعات', 'side' => 'sales'],
    ];

    protected $guarded = [];
    protected $casts = [
        'date' => 'date:Y-m-d', 'discount' => 'decimal:2', 'amount' => 'decimal:2', 'paid_amount' => 'decimal:2',
    ];

    public function lines()
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function treasury()
    {
        return $this->belongsTo(Treasury::class);
    }

    public function linked()
    {
        return $this->belongsTo(self::class, 'linked_invoice_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'linked_invoice_id');
    }

    public function isNote(): bool
    {
        return in_array($this->type, ['pdebit', 'scredit'], true);
    }

    /** يُنقص المخزن (بيع / مردود مشتريات) */
    public function stockOut(): bool
    {
        return in_array($this->type, ['sale', 'preturn'], true);
    }

    /** يدخل المبلغ المدفوع إلى الخزينة (بيع / مردود مشتريات) وإلا يخرج منها */
    public function cashIn(): bool
    {
        return in_array($this->type, ['sale', 'preturn'], true);
    }

    /** الفاتورة تزيد مديونية الطرف (مدين) */
    public function isDebit(): bool
    {
        return in_array($this->type, ['sale', 'preturn', 'pdebit'], true);
    }

    public function total(): float
    {
        if ($this->isNote()) {
            return round((float) $this->amount, 2);
        }
        $this->loadMissing('lines');
        $sum = $this->lines->sum(fn ($l) => (float) $l->qty * (float) $l->price - (float) $l->discount);

        return round($sum - (float) $this->discount, 2);
    }

    public function title(): string
    {
        return self::TYPES[$this->type]['one'].' رقم '.$this->no;
    }
}
