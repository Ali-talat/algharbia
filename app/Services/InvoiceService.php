<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(private StockService $stock, private TreasuryService $treasury)
    {
    }

    /* ---------------- الإنشاء ---------------- */

    public function create(array $d): Invoice
    {
        return DB::transaction(function () use ($d) {
            $d = $this->normalize($d);
            $this->validate($d);
            $inv = $this->store($d);
            Support::log($inv, 'إنشاء');
            Support::log($inv, 'ترحيل');
            $this->applyEffects($inv);

            if ($inv->type === 'purchase' && $this->isTrade($inv->warehouse_id)) {
                $this->makeLinkedSale($inv, $d['sale'] ?? []);
            }

            return $inv->fresh(['lines', 'party', 'warehouse', 'treasury', 'children']);
        });
    }

    /* ---------------- التعديل ---------------- */

    public function update(Invoice $inv, array $d): Invoice
    {
        if ($inv->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'لا يمكن تعديل مستند ملغى.']);
        }

        return DB::transaction(function () use ($inv, $d) {
            $d = $this->normalize($d + ['type' => $inv->type]);
            $d['type'] = $inv->type; // النوع لا يتغيّر
            $this->validate($d, $inv);
            $before = number_format($inv->total(), 2);
            $this->reverseEffects($inv);
            $this->fill($inv, $d);
            $this->applyEffects($inv->fresh(['lines']));
            Support::log($inv, 'تعديل', 'الإجمالي من '.$before.' إلى '.number_format($inv->fresh('lines')->total(), 2));

            foreach ($inv->children()->where('status', 'posted')->get() as $sale) {
                $this->reverseEffects($sale);
                $this->fillLinkedSale($sale, $inv->fresh('lines'), $d['sale'] ?? []);
                Support::log($sale, 'تعديل', 'تحديث تلقائي بسبب تعديل فاتورة الشراء رقم '.$inv->no);
            }

            return $inv->fresh(['lines', 'party', 'warehouse', 'treasury', 'children']);
        });
    }

    /* ---------------- الإلغاء ---------------- */

    public function cancel(Invoice $inv, string $reason): Invoice
    {
        if ($inv->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'المستند ملغى بالفعل.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'اكتب سبب الإلغاء.']);
        }

        return DB::transaction(function () use ($inv, $reason) {
            $this->reverseEffects($inv);
            $inv->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
            Support::log($inv, 'إلغاء', $reason);
            foreach ($inv->children()->where('status', 'posted')->get() as $sale) { // إلغاء متسلسل لفاتورة البيع المرتبطة
                $this->cancel($sale, 'إلغاء تلقائي بسبب إلغاء فاتورة الشراء رقم '.$inv->no);
            }

            return $inv->fresh();
        });
    }

    /* ---------------- تحذيرات للتأكيد (لا تمنع الحفظ) ---------------- */

    public function warnings(array $d, ?Invoice $editing = null): array
    {
        $d = $this->normalize($d);
        $this->assertNonNegativeAmounts($d);
        $w = [];
        $lines = $d['lines'];
        if (! in_array($d['type'], ['pdebit', 'scredit'], true)) {
            if (collect($lines)->contains(fn ($l) => (float) $l['price'] <= 0)) {
                $w[] = 'بعض الأصناف بدون سعر. هل تريد الحفظ بدون سعر؟';
            }
            foreach ($this->stock->shortages($d['type'], $d['warehouse_id'] ?? null, $lines, $editing) as $m) {
                $w[] = $m.' — هل أنت متأكد؟';
            }
        }
        if ($d['type'] === 'purchase' && $this->isTrade($d['warehouse_id'] ?? null) && ! empty($d['sale'])) {
            $w = array_merge($w, $this->tradeIssues($lines, $d['sale']['lines'] ?? []));
        }
        $dup = Invoice::where('type', $d['type'])->where('party_id', $d['party_id'] ?? 0)->where('date', $d['date'] ?? null)
            ->where('status', 'posted')->when($editing, fn ($q) => $q->where('id', '!=', $editing->id))->get()
            ->first(fn ($i) => abs($i->total() - $this->sumOf($d)) < 0.005);
        if ($dup) {
            $w[] = 'توجد فاتورة مماثلة (نفس الطرف والتاريخ والإجمالي) برقم '.$dup->no.'. هل تريد المتابعة؟';
        }

        return $w;
    }

    public function tradeIssues(array $purchase, array $sale): array
    {
        $w = [];
        $pq = $this->qtyByItem($purchase);
        $sq = $this->qtyByItem($sale);
        foreach ($pq as $item => $q) {
            if (abs($q - ($sq[$item] ?? 0)) > 0.0005) {
                $w[] = 'كمية الصنف رقم '.$item.' في البيع ('.($sq[$item] ?? 0).') تختلف عن الشراء ('.$q.').';
            }
        }
        foreach (array_diff_key($sq, $pq) as $item => $q) {
            $w[] = 'الصنف رقم '.$item.' موجود في البيع وليس في الشراء.';
        }
        $pp = [];
        foreach ($purchase as $l) {
            $pp[$l['item_id']] = (float) $l['price'];
        }
        foreach ($sale as $l) {
            if (isset($pp[$l['item_id']]) && (float) $l['price'] < $pp[$l['item_id']] - 0.00005) {
                $w[] = 'سعر بيع الصنف رقم '.$l['item_id'].' أقل من سعر الشراء.';
            }
        }

        return $w;
    }

    /* ---------------- داخلي ---------------- */

    private function normalize(array $d): array
    {
        $d['description'] = trim((string) ($d['description'] ?? ''));
        $d['reason'] = trim((string) ($d['reason'] ?? ''));
        $d['lines'] = collect($d['lines'] ?? [])->filter(fn ($l) => ! empty($l['item_id']) && (float) ($l['qty'] ?? 0) > 0)
            ->map(fn ($l) => ['item_id' => (int) $l['item_id'], 'qty' => (float) $l['qty'], 'price' => (float) ($l['price'] ?? 0), 'discount' => (float) ($l['discount'] ?? 0)])->values()->all();
        if (! empty($d['sale']['lines'])) {
            $d['sale']['lines'] = collect($d['sale']['lines'])->filter(fn ($l) => ! empty($l['item_id']) && (float) ($l['qty'] ?? 0) > 0)
                ->map(fn ($l) => ['item_id' => (int) $l['item_id'], 'qty' => (float) $l['qty'], 'price' => (float) ($l['price'] ?? 0), 'discount' => (float) ($l['discount'] ?? 0)])->values()->all();
        }
        $d['discount'] = (float) ($d['discount'] ?? 0);
        $d['amount'] = (float) ($d['amount'] ?? 0);
        $d['payment_type'] = $d['payment_type'] ?? 'credit';

        return $d;
    }

    private function sumOf(array $d): float
    {
        if (in_array($d['type'], ['pdebit', 'scredit'], true)) {
            return round($d['amount'], 2);
        }

        return round(collect($d['lines'])->sum(fn ($l) => $l['qty'] * $l['price'] - $l['discount']) - $d['discount'], 2);
    }

    private function validate(array $d, ?Invoice $editing = null): void
    {
        $this->assertNonNegativeAmounts($d);
        $err = [];
        if (! isset(Invoice::TYPES[$d['type'] ?? ''])) {
            $err['type'] = 'نوع المستند غير صحيح.';
        }
        if (empty($d['party_id'])) {
            $err['party_id'] = 'اختر العميل أو المورد.';
        }
        if (empty($d['date'])) {
            $err['date'] = 'اكتب التاريخ.';
        }
        $note = in_array($d['type'], ['pdebit', 'scredit'], true);
        if ($note) {
            if ($d['amount'] <= 0) {
                $err['amount'] = 'اكتب مبلغ الإشعار.';
            }
        } else {
            if (empty($d['lines'])) {
                $err['lines'] = 'أضف صنفًا واحدًا على الأقل بكمية أكبر من صفر.';
            }
            if (empty($d['warehouse_id'])) {
                $err['warehouse_id'] = 'اختر المخزن.';
            }
            $linkedSaleWarehouseLocked = $editing
                && $editing->type === 'sale'
                && $editing->linked_invoice_id;
            if ($linkedSaleWarehouseLocked && (int) $editing->warehouse_id !== (int) $d['warehouse_id']) {
                $err['warehouse_id'] = 'لا يمكن تغيير مخزن فاتورة البيع المرتبطة بفاتورة أخرى.';
            }
            $sub = collect($d['lines'])->sum(fn ($l) => $l['qty'] * $l['price'] - $l['discount']);
            if ($d['discount'] < 0 || $d['discount'] > $sub + 0.005) {
                $err['discount'] = 'خصم الفاتورة لا يمكن أن يكون سالبًا أو أكبر من إجمالي الأصناف.';
            }
            if (! empty($d['warehouse_id']) && $this->isTrade($d['warehouse_id'])) {
                $linkedTradeSale = $linkedSaleWarehouseLocked
                    && (int) $editing->warehouse_id === (int) $d['warehouse_id']
                    && Invoice::whereKey($editing->linked_invoice_id)
                        ->where('type', 'purchase')
                        ->where('warehouse_id', $d['warehouse_id'])
                        ->exists();
                if ($d['type'] === 'sale' && ! ($d['_internal'] ?? false) && ! $linkedTradeSale) {
                    $err['warehouse_id'] = 'لا يُباع مباشرة من مخزن النشاط التجاري؛ يتم البيع من داخل فاتورة الشراء.';
                }
                if ($d['type'] === 'purchase' && empty($d['sale']['party_id']) && ! $editing) {
                    $err['sale.party_id'] = 'اختر العميل في قسم فاتورة البيع للنشاط التجاري.';
                }
            }

        }
        $total = $this->sumOf($d);
        $pt = $d['payment_type'];
        if (! $note && $pt !== 'credit' && ! ($d['_internal'] ?? false)) {
            if (empty($d['treasury_id'])) {
                $err['treasury_id'] = 'اختر الخزينة للفاتورة النقدية.';
            }
            $paid = $pt === 'cash' ? $total : (float) ($d['paid_amount'] ?? 0);
            if ($pt === 'partial' && ($paid <= 0 || $paid >= $total)) {
                $err['paid_amount'] = 'المبلغ المدفوع يجب أن يكون أكبر من صفر وأقل من إجمالي الفاتورة.';
            }
        }
        if ($err) {
            throw ValidationException::withMessages($err);
        }
    }

    private function assertNonNegativeAmounts(array $data): void
    {
        $errors = [];
        if ((float) ($data['discount'] ?? 0) < 0) {
            $errors['discount'] = 'خصم الفاتورة لا يمكن أن يكون سالبًا.';
        }

        foreach ($data['lines'] ?? [] as $index => $line) {
            if ((float) ($line['price'] ?? 0) < 0) {
                $errors["lines.{$index}.price"] = 'السعر لا يمكن أن يكون سالبًا.';
            }
            if ((float) ($line['discount'] ?? 0) < 0) {
                $errors["lines.{$index}.discount"] = 'خصم الصنف لا يمكن أن يكون سالبًا.';
            }
        }

        if (isset($data['sale']['discount']) && (float) $data['sale']['discount'] < 0) {
            $errors['sale.discount'] = 'خصم فاتورة البيع لا يمكن أن يكون سالبًا.';
        }
        foreach ($data['sale']['lines'] ?? [] as $index => $line) {
            if ((float) ($line['price'] ?? 0) < 0) {
                $errors["sale.lines.{$index}.price"] = 'سعر الصنف في فاتورة البيع لا يمكن أن يكون سالبًا.';
            }
            if ((float) ($line['discount'] ?? 0) < 0) {
                $errors["sale.lines.{$index}.discount"] = 'خصم الصنف في فاتورة البيع لا يمكن أن يكون سالبًا.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function isTrade(?int $whId): bool
    {
        return $whId && (bool) Warehouse::whereKey($whId)->value('is_trade');
    }

    private function store(array $d): Invoice
    {
        $inv = new Invoice(['type' => $d['type'], 'no' => Support::nextNo('invoice:'.$d['type']), 'status' => 'posted', 'user_id' => auth()->id()]);
        $inv->date = $d['date']; // يضمن تحويل التاريخ لكائن Carbon قبل الحفظ
        $this->fill($inv, $d, true);

        return $inv;
    }

    private function fill(Invoice $inv, array $d, bool $isNew = false): void
    {
        $note = in_array($inv->type, ['pdebit', 'scredit'], true);
        $total = $this->sumOf($d);
        $pt = $note ? 'credit' : $d['payment_type'];
        if ($d['_internal'] ?? false) {
            $pt = 'credit';
        }
        $paid = $pt === 'cash' ? $total : ($pt === 'partial' ? (float) $d['paid_amount'] : 0);
        $inv->fill([
            'date' => $d['date'], 'party_id' => $d['party_id'], 'warehouse_id' => $note ? null : $d['warehouse_id'],
            'payment_type' => $pt, 'treasury_id' => $pt === 'credit' ? null : ($d['treasury_id'] ?? null), 'paid_amount' => $paid,
            'discount' => $note ? 0 : $d['discount'], 'amount' => $note ? $d['amount'] : 0,
            'ref_no' => $d['ref_no'] ?? null, 'reason' => $d['reason'] ?? null,
            'description' => $d['description'] ?: null,
            'linked_invoice_id' => $d['linked_invoice_id'] ?? $inv->linked_invoice_id,
        ]);
        $inv->save();
        if (! $note) {
            $inv->lines()->delete();
            foreach ($d['lines'] as $l) {
                $inv->lines()->create($l);
            }
        }
        $inv->unsetRelation('lines');
    }

    private function applyEffects(Invoice $inv): void
    {
        $inv->loadMissing('lines');
        $this->stock->apply($inv);
        $paid = (float) $inv->paid_amount;
        if ($inv->treasury_id && $paid > 0) {
            $inv->loadMissing('party');
            $note = ($inv->cashIn() ? 'مبلغ من ' : 'مبلغ مدفوع في ').Invoice::TYPES[$inv->type]['one'].' رقم '.$inv->no.' — '.$inv->party->name;
            $this->treasury->post($inv->treasury_id, $inv->cashIn() ? 'in' : 'out', $paid, 'invoice', $inv->id, $inv->date->toDateString(), $note);
        }
    }

    private function reverseEffects(Invoice $inv): void
    {
        $this->stock->reverse($inv);
        $this->treasury->reverse('invoice', $inv->id, 'عكس '.$inv->title());
    }

    /* ---------- فاتورة البيع المرتبطة بشراء النشاط التجاري ---------- */

    private function makeLinkedSale(Invoice $purchase, array $sale): void
    {
        $lines = ! empty($sale['lines']) ? $sale['lines'] : $purchase->lines->map(fn ($l) => ['item_id' => $l->item_id, 'qty' => (float) $l->qty, 'price' => (float) $l->price, 'discount' => 0])->all();
        $d = $this->normalize([
            'type' => 'sale', 'date' => $purchase->date->toDateString(), 'party_id' => $sale['party_id'], 'warehouse_id' => $purchase->warehouse_id,
            'payment_type' => 'credit', 'lines' => $lines, 'discount' => $sale['discount'] ?? 0, 'linked_invoice_id' => $purchase->id, '_internal' => true,
            'ref_no' => 'مرتبطة بفاتورة الشراء رقم '.$purchase->no,
        ]);
        $this->validate($d);
        $s = $this->store($d);
        Support::log($s, 'إنشاء', 'تلقائيًا من فاتورة الشراء رقم '.$purchase->no);
        Support::log($s, 'ترحيل');
        $this->applyEffects($s);
    }

    private function fillLinkedSale(Invoice $sale, Invoice $purchase, array $data): void
    {
        $lines = ! empty($data['lines']) ? $data['lines'] : $purchase->lines->map(fn ($l) => ['item_id' => $l->item_id, 'qty' => (float) $l->qty, 'price' => (float) $l->price, 'discount' => 0])->all();
        $d = $this->normalize([
            'type' => 'sale', 'date' => $purchase->date->toDateString(), 'party_id' => $data['party_id'] ?? $sale->party_id,
            'warehouse_id' => $purchase->warehouse_id, 'payment_type' => 'credit', 'lines' => $lines, 'discount' => $data['discount'] ?? $sale->discount,
            '_internal' => true, 'ref_no' => $sale->ref_no,
        ]);
        $this->fill($sale, $d);
        $this->applyEffects($sale->fresh(['lines']));
    }

    private function qtyByItem(array $lines): array
    {
        $o = [];
        foreach ($lines as $l) {
            $o[$l['item_id']] = ($o[$l['item_id']] ?? 0) + (float) $l['qty'];
        }

        return $o;
    }
}
