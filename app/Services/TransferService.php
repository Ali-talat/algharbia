<?php

namespace App\Services;

use App\Models\Transfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferService
{
    public function __construct(private TreasuryService $treasury)
    {
    }

    public function create(array $d): Transfer
    {
        $amount = (float) ($d['amount'] ?? 0);
        if (empty($d['from_treasury_id']) || empty($d['to_treasury_id']) || $d['from_treasury_id'] == $d['to_treasury_id']) {
            throw ValidationException::withMessages(['to_treasury_id' => 'اختر خزينتين مختلفتين.']);
        }
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'اكتب مبلغًا أكبر من صفر.']);
        }

        return DB::transaction(function () use ($d, $amount) {
            $t = new Transfer(['no' => Support::nextNo('transfer'), 'status' => 'posted', 'user_id' => auth()->id()]);
            $t->date = $d['date'];
            $t->fill(['from_treasury_id' => $d['from_treasury_id'], 'to_treasury_id' => $d['to_treasury_id'], 'amount' => $amount, 'notes' => $d['notes'] ?? null]);
            $t->save();
            $date = $t->date->toDateString();
            $this->treasury->post($t->from_treasury_id, 'out', $amount, 'transfer', $t->id, $date, 'تحويل صادر رقم '.$t->no);
            $this->treasury->post($t->to_treasury_id, 'in', $amount, 'transfer', $t->id, $date, 'تحويل وارد رقم '.$t->no);
            Support::log($t, 'إنشاء');

            return $t;
        });
    }

    public function cancel(Transfer $t, string $reason): Transfer
    {
        if ($t->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'التحويل ملغى بالفعل.']);
        }

        return DB::transaction(function () use ($t, $reason) {
            $this->treasury->reverse('transfer', $t->id);
            $t->update(['status' => 'cancelled']);
            Support::log($t, 'إلغاء', $reason);

            return $t;
        });
    }
}
