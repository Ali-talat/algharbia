<?php

namespace App\Services;

use App\Models\Voucher;
use App\Models\Party;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    public function __construct(private TreasuryService $treasury)
    {
    }

    public function create(array $d): Voucher
    {
        return DB::transaction(function () use ($d) {
            $this->validate($d);
            $v = new Voucher(['type' => $d['type'], 'no' => Support::nextNo('voucher:'.$d['type']), 'status' => 'posted', 'user_id' => auth()->id()]);
            $this->fillAndSave($v, $d);
            Support::log($v, 'إنشاء');
            $this->post($v);

            return $v->fresh(['party', 'treasury']);
        });
    }

    public function update(Voucher $v, array $d): Voucher
    {
        if ($v->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'لا يمكن تعديل مستند ملغى.']);
        }

        return DB::transaction(function () use ($v, $d) {
            $d['type'] = $v->type;
            $this->validate($d);
            $this->treasury->reverse('voucher', $v->id);
            $this->fillAndSave($v, $d);
            Support::log($v, 'تعديل');
            $this->post($v->fresh());

            return $v->fresh(['party', 'treasury']);
        });
    }

    public function cancel(Voucher $v, string $reason): Voucher
    {
        if ($v->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'المستند ملغى بالفعل.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'اكتب سبب الإلغاء.']);
        }

        return DB::transaction(function () use ($v, $reason) {
            $this->treasury->reverse('voucher', $v->id);
            $v->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
            Support::log($v, 'إلغاء', $reason);

            return $v->fresh();
        });
    }

    /** تغيير حالة الشيك: الخزينة تتأثر فقط عند «تم الصرف» */
    public function setChequeStatus(Voucher $v, string $status): Voucher
    {
        if ($v->pay_method !== 'check' || $v->status !== 'posted' || ! isset(Voucher::CHEQUE[$status])) {
            throw ValidationException::withMessages(['cheque_status' => 'لا يمكن تغيير حالة هذا المستند.']);
        }

        return DB::transaction(function () use ($v, $status) {
            $old = $v->cheque_status;
            $this->treasury->reverse('voucher', $v->id);
            $v->update(['cheque_status' => $status]);
            $this->post($v->fresh());
            Support::log($v, 'تغيير حالة الشيك', (Voucher::CHEQUE[$old] ?? '').' ← '.Voucher::CHEQUE[$status]);

            return $v->fresh();
        });
    }

    private function post(Voucher $v): void
    {
        if ($v->affectsTreasury()) {
            $note = $v->title().($v->party_id ? ' — '.$v->party->name : ($v->category ? ' — '.$v->category : ''));
            $this->treasury->post($v->treasury_id, $v->type === 'receipt' ? 'in' : 'out', (float) $v->amount, 'voucher', $v->id, $v->date->toDateString(), $note);
        }
    }

    private function validate(array $d): void
    {
        $e = [];
        if (! in_array($d['type'] ?? '', ['receipt', 'payment'], true)) {
            $e['type'] = 'نوع السند غير صحيح.';
        }
        if (empty($d['date'])) {
            $e['date'] = 'اكتب التاريخ.';
        }
        if (empty($d['treasury_id'])) {
            $e['treasury_id'] = 'اختر الخزينة.';
        }
        if ((float) ($d['amount'] ?? 0) <= 0) {
            $e['amount'] = 'اكتب مبلغًا أكبر من صفر.';
        }
        $isParty = ! empty($d['party_id']);
        if ($isParty && ! Party::whereKey($d['party_id'])->where('active', true)->exists()) {
            $e['party_id'] = 'اختر الطرف من القائمة.';
        }
        if (! $isParty) {
            $categories = ($d['type'] ?? '') === 'receipt' ? Voucher::RECEIPT_CATEGORIES : Voucher::PAYMENT_CATEGORIES;
            if (! in_array($d['category'] ?? '', $categories, true)) {
                $e['category'] = 'اختر تصنيفًا صحيحًا.';
            }
            if (($d['type'] ?? '') === 'receipt' && mb_strlen(trim((string) ($d['description'] ?? ''))) < 1) {
                $e['description'] = 'البيان مطلوب في هذا النوع.';
            }
        }
        if (($d['pay_method'] ?? 'cash') === 'check' && (empty($d['cheque_no']) || empty($d['cheque_due']))) {
            $e['cheque_no'] = 'اكتب رقم الشيك وتاريخ الاستحقاق.';
        }
        if ($e) {
            throw ValidationException::withMessages($e);
        }
    }

    private function fillAndSave(Voucher $v, array $d): void
    {
        $check = ($d['pay_method'] ?? 'cash') === 'check';
        $partyId = $d['party_id'] ?? null;
        $v->date = $d['date'];
        $v->fill([
            'party_id' => $partyId ?: null, 'category' => $partyId ? null : ($d['category'] ?? null),
            'treasury_id' => $d['treasury_id'], 'amount' => $d['amount'], 'pay_method' => $check ? 'check' : 'cash',
            'cheque_no' => $check ? $d['cheque_no'] : null, 'cheque_bank' => $check ? ($d['cheque_bank'] ?? null) : null,
            'cheque_due' => $check ? $d['cheque_due'] : null, 'cheque_status' => $check ? ($d['cheque_status'] ?? $v->cheque_status ?? 'pending') : null,
            'description' => $d['description'] ?? null,
        ]);
        $v->save();
    }
}
