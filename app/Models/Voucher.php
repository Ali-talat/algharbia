<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date:Y-m-d', 'cheque_due' => 'date:Y-m-d', 'amount' => 'decimal:2'];

    public const CHEQUE = ['cleared' => 'تم الصرف', 'pending' => 'تحت الصرف', 'rejected' => 'مرفوض', 'notcleared' => 'لم يتم الصرف'];
    public const RECEIPT_CATEGORIES = ['استرداد مصروفات', 'إيرادات أخرى', 'بيع مخلفات وأكياس', 'إيجار محصّل', 'أخرى'];
    public const PAYMENT_CATEGORIES = ['مرتبات الموظفين', 'صدقات', 'إكراميات', 'مصروفات المكتب', 'مصروفات وعمولات بنكية', 'مصروفات البوفيه', 'مصروفات السيارات'];

    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    public function treasury()
    {
        return $this->belongsTo(Treasury::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function title(): string
    {
        return ($this->type === 'receipt' ? 'سند قبض رقم ' : 'سند صرف رقم ').$this->no;
    }

    /** هل يؤثر السند في رصيد الخزينة الآن؟ الشيك لا يؤثر إلا عند «تم الصرف» */
    public function affectsTreasury(): bool
    {
        return $this->status === 'posted' && ($this->pay_method !== 'check' || $this->cheque_status === 'cleared');
    }
}
