<?php

namespace App\Services;

use App\Models\Treasury;
use App\Models\TreasuryTransaction;
use Illuminate\Validation\ValidationException;

class TreasuryService
{
    /** يسجّل حركة في الخزينة ويمنع الرصيد السالب */
    public function post(int $treasuryId, string $dir, float $amount, string $sourceType, int $sourceId, string $date, ?string $note = null): void
    {
        if ($amount <= 0) {
            return;
        }
        $t = Treasury::findOrFail($treasuryId);
        $this->guard($t, $dir, $amount);
        TreasuryTransaction::create([
            'treasury_id' => $t->id, 'date' => $date, 'direction' => $dir, 'amount' => $amount,
            'source_type' => $sourceType, 'source_id' => $sourceId, 'note' => $note,
        ]);
    }

    /** يعكس كل الحركات القائمة لمصدر معيّن بحركات مقابلة */
    public function reverse(string $sourceType, int $sourceId, ?string $note = null): void
    {
        $rows = TreasuryTransaction::where('source_type', $sourceType)->where('source_id', $sourceId)
            ->whereNull('reversal_of')->whereDoesntHave('reversals')->get();
        foreach ($rows as $r) {
            $dir = $r->direction === 'in' ? 'out' : 'in';
            $this->guard($r->treasury, $dir, (float) $r->amount);
            TreasuryTransaction::create([
                'treasury_id' => $r->treasury_id, 'date' => $r->date->toDateString(), 'direction' => $dir, 'amount' => $r->amount,
                'source_type' => $sourceType, 'source_id' => $sourceId, 'note' => $note ?: 'عكس: '.$r->note, 'reversal_of' => $r->id,
            ]);
        }
    }

    public function guard(Treasury $t, string $dir, float $amount): void
    {
        if ($dir === 'out' && $t->balance() - $amount < -0.005) {
            throw ValidationException::withMessages([
                'treasury_id' => 'رصيد «'.$t->name.'» لا يكفي لهذه العملية (الرصيد '.number_format($t->balance(), 2).').',
            ]);
        }
    }
}
