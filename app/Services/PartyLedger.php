<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Voucher;

/** كشف حساب الطرف (عميل ومورد في جدول واحد): الرصيد = افتتاحي + مدين − دائن */
class PartyLedger
{
    /** @return array<int,array{g:string,d:string,o:int,n:int,t:string,sub:string,dr:float,cr:float}> */
    public function events(Party $p): array
    {
        $ev = [];
        $invoices = Invoice::with(['lines.item', 'treasury'])->where('party_id', $p->id)->where('status', 'posted')->get();
        foreach ($invoices as $i) {
            $total = $i->total();
            $items = $i->isNote() ? (string) $i->reason
                : $i->lines->map(fn ($l) => $l->item->name.' '.$this->q($l->qty).' × '.number_format((float) $l->price, 2))->implode('، ');
            $lineDetails = $i->isNote() ? [] : $i->lines->map(fn ($l) => [
                'name' => $l->item->name,
                'qty' => (float) $l->qty,
                'price' => (float) $l->price,
                'discount' => (float) $l->discount,
                'total' => $l->total(),
            ])->values()->all();
            $g = $i->type === 'sale' ? 'sale' : ($i->type === 'purchase' ? 'purchase' : 'adj');
            $ev[] = ['g' => $g, 'd' => $i->date->toDateString(), 'o' => 0, 'n' => $i->no, 't' => Invoice::TYPES[$i->type]['one'].' رقم '.$i->no,
                'sub' => $items, 'description' => trim((string) $i->description), 'lines' => $lineDetails, 'treasury' => null,
                'dr' => $i->isDebit() ? $total : 0.0, 'cr' => $i->isDebit() ? 0.0 : $total, 'type' => $i->type, 'id' => $i->id];
            if ((float) $i->paid_amount > 0 && ! $i->isNote()) {
                $in = $i->cashIn();
                $paid = (float) $i->paid_amount;
                $ev[] = ['g' => $in ? 'in' : 'out', 'd' => $i->date->toDateString(), 'o' => 1, 'n' => $i->no,
                    't' => ($in ? 'تحصيل نقدي' : 'دفع نقدي').' عن '.Invoice::TYPES[$i->type]['one'].' '.$i->no,
                    'sub' => $i->treasury ? ($in ? 'وارد :: ' : 'صادر :: ').$i->treasury->name : '',
                    'document_kind' => 'invoice', 'id' => $i->id,
                    'dr' => $in ? 0.0 : $paid, 'cr' => $in ? $paid : 0.0];
            }
        }
        $vs = Voucher::with('treasury')->where('party_id', $p->id)->where('status', 'posted')
            ->where(fn ($q) => $q->whereNull('cheque_status')->orWhere('cheque_status', '!=', 'rejected'))->get();
        foreach ($vs as $v) {
            $rc = $v->type === 'receipt';
            $amt = (float) $v->amount;
            $ev[] = ['g' => $rc ? 'in' : 'out', 'd' => $v->date->toDateString(), 'o' => 2, 'n' => $v->no,
                't' => $v->title().($v->pay_method === 'check' ? ' (شيك '.$v->cheque_no.')' : ''),
                'sub' => $v->description ?: '',
                'lines' => [],
                'treasury' => $v->treasury?->name,
                'document_kind' => 'voucher',
                'id' => $v->id,
                'dr' => $rc ? 0.0 : $amt, 'cr' => $rc ? $amt : 0.0];
        }
        usort($ev, fn ($a, $b) => [$a['d'], $a['o'], $a['n']] <=> [$b['d'], $b['o'], $b['n']]);

        return $ev;
    }

    /** الرصيد حتى تاريخ (شامل). موجب = مدين، سالب = دائن */
    public function balance(Party $p, ?string $upTo = null): float
    {
        $b = (float) $p->opening_balance;
        foreach ($this->events($p) as $e) {
            if (! $upTo || $e['d'] <= $upTo) {
                $b += $e['dr'] - $e['cr'];
            }
        }

        return round($b, 2);
    }

    private function q($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.');
    }
}
