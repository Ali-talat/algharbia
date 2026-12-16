<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Party;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Treasury;
use App\Models\TreasuryTransaction;
use App\Models\Warehouse;

class ReportService
{
    public function __construct(private PartyLedger $ledger, private StockService $stock)
    {
    }

    /** كشف حساب عميل/مورد بأقسام: مبيعات، مشتريات، إيداعات، مسحوبات، مردودات، إشعارات */
    public function partyStatement(Party $p, string $from, string $to): array
    {
        $ev = $this->ledger->events($p);
        $open = (float) $p->opening_balance;
        $current = (float) $p->opening_balance;
        $today = now()->toDateString();
        foreach ($ev as $e) {
            if ($e['d'] < $from) {
                $open += $e['dr'] - $e['cr'];
            }
            if ($e['d'] <= $today) {
                $current += $e['dr'] - $e['cr'];
            }
        }
        $in = fn ($e) => $e['d'] >= $from && $e['d'] <= $to;
        $running = (float) $open;
        foreach ($ev as &$event) {
            if ($in($event)) {
                $running += (float) $event['dr'] - (float) $event['cr'];
                $event['bal'] = round($running, 2);
            }
        }
        unset($event);
        $by = fn (callable $f) => array_values(array_filter($ev, fn ($e) => $in($e) && $f($e)));
        $sections = [
            'sale' => ['title' => 'مبيعات', 'rows' => $by(fn ($e) => ($e['type'] ?? '') === 'sale')],
            'purchase' => ['title' => 'مشتريات', 'rows' => $by(fn ($e) => ($e['type'] ?? '') === 'purchase')],
            'in' => ['title' => 'سندات القبض والتحصيل', 'rows' => $by(fn ($e) => $e['g'] === 'in' && ! isset($e['type']))],
            'out' => ['title' => 'سندات الصرف والدفع', 'rows' => $by(fn ($e) => $e['g'] === 'out' && ! isset($e['type']))],
            'sreturn' => ['title' => 'مردود مبيعات', 'rows' => $by(fn ($e) => ($e['type'] ?? '') === 'sreturn')],
            'preturn' => ['title' => 'مردود مشتريات', 'rows' => $by(fn ($e) => ($e['type'] ?? '') === 'preturn')],
            'notes' => ['title' => 'إشعارات الخصم', 'rows' => $by(fn ($e) => in_array($e['type'] ?? '', ['pdebit', 'scredit'], true))],
        ];
        $td = $tc = 0.0;
        foreach ($sections as $k => &$s) {
            $s['dr'] = array_sum(array_column($s['rows'], 'dr'));
            $s['cr'] = array_sum(array_column($s['rows'], 'cr'));
            $s['count'] = count($s['rows']);
            $td += $s['dr'];
            $tc += $s['cr'];
        }
        unset($s);

        $periodRows = $by(fn () => true);
        $running = (float) $open;
        foreach ($periodRows as &$row) {
            $running += (float) $row['dr'] - (float) $row['cr'];
            $row['bal'] = round($running, 2);
        }
        unset($row);

        return ['party' => $p, 'from' => $from, 'to' => $to, 'open' => round($open, 2), 'rows' => $periodRows, 'sections' => array_filter($sections, fn ($s) => $s['count']),
            'dr' => round($td, 2), 'cr' => round($tc, 2), 'end' => round($open + $td - $tc, 2), 'current' => round($current, 2)];
    }

    public function partyBalances(?string $q = null): array
    {
        $rows = [];
        foreach (Party::orderBy('code')->get() as $p) {
            if ($q && ! str_contains(mb_strtolower($p->name), mb_strtolower($q)) && $p->code !== trim($q)) {
                continue;
            }
            $rows[] = ['party' => $p, 'balance' => $this->ledger->balance($p)];
        }

        return [
            'rows' => $rows,
            'dr' => round(array_sum(array_map(fn ($r) => max($r['balance'], 0), $rows)), 2),
            'cr' => round(-array_sum(array_map(fn ($r) => min($r['balance'], 0), $rows)), 2),
        ];
    }

    /** حركة صنف: وارد/صادر والرصيد بعد كل حركة */
    public function itemCard(Item $item, string $from, string $to, ?int $warehouseId = null): array
    {
        $all = StockMovement::with(['warehouse', 'invoice.party', 'invoice.lines'])->where('item_id', $item->id)->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderBy('date')->orderBy('id')->get();
        $open = 0.0;
        $rows = [];
        $bal = 0.0;
        $inValue = $outValue = 0.0;
        foreach ($all as $m) {
            $delta = $m->direction === 'in' ? (float) $m->qty : -(float) $m->qty;
            if ($m->date->toDateString() < $from) {
                $open += $delta;
                $bal = $open;
                continue;
            }
            if ($m->date->toDateString() > $to) {
                continue;
            }
            $bal += $delta;
            $inv = $m->invoice;
            $label = $inv ? Invoice::TYPES[$inv->type]['one'] : 'حركة';
            $lines = $inv?->lines->where('item_id', $item->id) ?? collect();
            $lineQty = (float) $lines->sum('qty');
            $lineGross = (float) $lines->sum(fn ($line) => (float) $line->qty * (float) $line->price);
            $lineDiscount = (float) $lines->sum('discount');
            $price = $lineQty > 0 ? $lineGross / $lineQty : 0.0;
            $discount = $lineQty > 0 ? $lineDiscount * (float) $m->qty / $lineQty : 0.0;
            $total = round((float) $m->qty * $price, 2);
            $partyName = $inv?->party?->name;
            $buyer = $inv && in_array($inv->type, ['sale', 'sreturn'], true) ? $partyName : null;
            $seller = $inv && in_array($inv->type, ['purchase', 'preturn'], true) ? $partyName : null;
            if ($m->direction === 'in') {
                $inValue += $total;
            } else {
                $outValue += $total;
            }

            $rows[] = [
                'date' => $m->date->toDateString(),
                'type' => $inv?->type,
                'section' => match ($inv?->type) {
                    'purchase' => 'فواتير المشتريات',
                    'sale' => 'فواتير المبيعات',
                    'sreturn' => 'مردود مبيعات',
                    'preturn' => 'مردود مشتريات',
                    default => 'حركات أخرى',
                },
                'sort_id' => $m->id,
                'kind' => ($m->kind === 'reversal' ? 'عكس ' : '').$label,
                'ref' => $inv?->no,
                'ref_no' => $inv?->ref_no,
                'notes' => $inv?->description ?: $inv?->reason,
                'status' => $inv?->status === 'cancelled' ? 'ملغاة' : null,
                'warehouse' => $m->warehouse?->name,
                'seller' => $seller,
                'buyer' => $buyer,
                'party' => $seller ?: $buyer,
                'in' => $m->direction === 'in' ? (float) $m->qty : 0.0,
                'out' => $m->direction === 'out' ? (float) $m->qty : 0.0,
                'price' => round($price, 4),
                'discount' => round($discount, 2),
                'total' => $total,
                'bal' => round($bal, 3),
            ];
        }
        $typeOrder = ['purchase' => 0, 'sale' => 1, 'sreturn' => 2, 'preturn' => 3];
        usort($rows, fn ($a, $b) => [
            $typeOrder[$a['type']] ?? 4,
            $a['date'],
            $a['sort_id'],
        ] <=> [
            $typeOrder[$b['type']] ?? 4,
            $b['date'],
            $b['sort_id'],
        ]);
        foreach ($rows as &$row) {
            unset($row['type'], $row['sort_id']);
        }
        unset($row);

        return [
            'item' => $item,
            'from' => $from,
            'to' => $to,
            'warehouse' => $warehouseId ? Warehouse::find($warehouseId) : null,
            'open' => round($open, 3),
            'rows' => $rows,
            'close' => round($bal, 3),
            'available' => $this->stock->qty($item->id, $warehouseId),
            'in' => array_sum(array_column($rows, 'in')),
            'out' => array_sum(array_column($rows, 'out')),
            'in_value' => round($inValue, 2),
            'out_value' => round($outValue, 2),
        ];
    }

    /** تفصيل حركة الصنف: مشتريات / مردودات مشتريات / مبيعات / مردودات مبيعات */
    public function itemDetail(Item $item, string $from, string $to): array
    {
        $card = $this->itemCard($item, $from, $to);
        $secs = [];
        foreach (['purchase' => 'مشتريات الصنف', 'sale' => 'مبيعات الصنف', 'sreturn' => 'مردودات مبيعات الصنف', 'preturn' => 'مردودات مشتريات الصنف'] as $type => $title) {
            $invs = Invoice::with(['party', 'lines', 'warehouse'])->where('type', $type)->where('status', 'posted')
                ->whereBetween('date', [$from, $to])->whereHas('lines', fn ($q) => $q->where('item_id', $item->id))->orderBy('date')->orderBy('no')->get();
            $rows = [];
            foreach ($invs as $i) {
                foreach ($i->lines->where('item_id', $item->id) as $l) {
                    $rows[] = ['inv' => $i, 'qty' => (float) $l->qty, 'price' => (float) $l->price, 'disc' => (float) $l->discount, 'total' => $l->total()];
                }
            }
            if ($rows) {
                $secs[] = ['type' => $type, 'title' => $title, 'rows' => $rows, 'qty' => array_sum(array_column($rows, 'qty')), 'total' => round(array_sum(array_column($rows, 'total')), 2)];
            }
        }

        return ['item' => $item, 'open' => $card['open'], 'close' => $card['close'], 'sections' => $secs];
    }

    public function stockBalances(?int $warehouseId = null): array
    {
        $stocks = Stock::with(['item', 'warehouse'])->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))->get();

        if (! $warehouseId) {
            $stocks = $stocks->groupBy('item_id')->map(function ($itemStocks) {
                $stock = $itemStocks->first();
                $stock->qty = $itemStocks->sum(fn ($itemStock) => (float) $itemStock->qty);

                return $stock;
            })->values();
        }

        return $stocks->sortBy(fn ($stock) => (int) $stock->item->code)->values()->all();
    }

    /** تجميع كميات المبيعات من مخزن بين رقمي إذن (لمطابقة دفتر الأذون الورقي) */
    public function bookTotals(int $warehouseId, int $fromNo, int $toNo): array
    {
        $invs = Invoice::with('lines.item')->where('type', 'sale')->where('warehouse_id', $warehouseId)
            ->whereBetween('no', [$fromNo, $toNo])->orderBy('no')->get();
        $live = $invs->where('status', 'posted');
        $sum = [];
        foreach ($live as $i) {
            foreach ($i->lines as $l) {
                $sum[$l->item_id] = ($sum[$l->item_id] ?? 0) + (float) $l->qty;
            }
        }
        $items = Item::whereIn('id', array_keys($sum))->get()->sortBy(fn ($i) => (int) $i->code);
        $have = $live->pluck('no')->all();
        $missing = array_values(array_diff(range($fromNo, $toNo), $have));

        return ['rows' => $items->map(fn ($it) => ['item' => $it, 'qty' => $sum[$it->id]])->values()->all(), 'numbers' => $live->pluck('no')->values()->all(),
            'missing' => $missing, 'count' => $live->count(), 'range' => $toNo - $fromNo + 1, 'warehouse' => Warehouse::find($warehouseId)];
    }

    public function treasuryStatement(Treasury $t, string $from, string $to): array
    {
        $tx = TreasuryTransaction::where('treasury_id', $t->id)->orderBy('date')->orderBy('id')->get();
        $open = (float) $t->opening_balance;
        $rows = [];
        $bal = $open;
        foreach ($tx as $x) {
            $d = $x->date->toDateString();
            $delta = $x->direction === 'in' ? (float) $x->amount : -(float) $x->amount;
            if ($d < $from) {
                $open += $delta;
                $bal = $open;
                continue;
            }
            if ($d > $to) {
                continue;
            }
            $bal += $delta;
            $rows[] = ['date' => $d, 'note' => $x->note, 'in' => $x->direction === 'in' ? (float) $x->amount : 0.0, 'out' => $x->direction === 'out' ? (float) $x->amount : 0.0, 'bal' => round($bal, 2)];
        }

        return ['treasury' => $t, 'open' => round($open, 2), 'rows' => $rows, 'close' => round($bal, 2)];
    }

    public function invoicesReport(string $type, string $from, string $to): array
    {
        $rows = Invoice::with(['party', 'warehouse', 'lines'])->where('type', $type)->where('status', 'posted')->whereBetween('date', [$from, $to])->orderBy('date')->orderBy('no')->get();

        return ['rows' => $rows, 'total' => round($rows->sum(fn ($i) => $i->total()), 2), 'paid' => round((float) $rows->sum('paid_amount'), 2)];
    }

    public function itemInvoicesReport(string $side, string $from, string $to, ?int $itemId = null, ?int $warehouseId = null): array
    {
        [$types, $returnType] = match ($side) {
            'sales' => [['sale', 'sreturn'], 'sreturn'],
            'purchases' => [['purchase', 'preturn'], 'preturn'],
            default => throw new \InvalidArgumentException('Report side must be sales or purchases.'),
        };

        $invoices = Invoice::with(['party', 'warehouse', 'lines.item'])
            ->whereIn('type', $types)
            ->where('status', 'posted')
            ->whereBetween('date', [$from, $to])
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->when($itemId, fn ($query) => $query->whereHas('lines', fn ($lines) => $lines->where('item_id', $itemId)))
            ->whereHas('lines')
            ->orderBy('date')
            ->orderBy('no')
            ->get();

        $rows = [];
        $normalQuantity = $returnQuantity = $normalTotal = $returnTotal = 0.0;

        foreach ($invoices as $invoice) {
            $lines = $invoice->lines;
            $lineSubtotal = (float) $lines->sum(fn ($line) => $line->total());
            $lastLineKey = $lines->keys()->last();
            $allocatedInvoiceDiscount = 0.0;

            foreach ($lines as $key => $line) {
                $lineNet = (float) $line->total();
                if ($lineSubtotal > 0 && (float) $invoice->discount > 0) {
                    $invoiceDiscount = $key === $lastLineKey
                        ? round((float) $invoice->discount - $allocatedInvoiceDiscount, 2)
                        : round((float) $invoice->discount * $lineNet / $lineSubtotal, 2);
                } else {
                    $invoiceDiscount = 0.0;
                }
                $allocatedInvoiceDiscount += $invoiceDiscount;

                if ($itemId !== null && (int) $line->item_id !== $itemId) {
                    continue;
                }

                $isReturn = $invoice->type === $returnType;
                $sign = $isReturn ? -1 : 1;
                $quantity = (float) $line->qty;
                $net = round($lineNet - $invoiceDiscount, 2);

                if ($isReturn) {
                    $returnQuantity += $quantity;
                    $returnTotal += $net;
                } else {
                    $normalQuantity += $quantity;
                    $normalTotal += $net;
                }

                $rows[] = [
                    'invoice' => $invoice,
                    'item' => $line->item,
                    'is_return' => $isReturn,
                    'kind' => Invoice::TYPES[$invoice->type]['one'],
                    'quantity' => $sign * $quantity,
                    'price' => (float) $line->price,
                    'gross' => round($quantity * (float) $line->price, 2),
                    'line_discount' => (float) $line->discount,
                    'invoice_discount' => $invoiceDiscount,
                    'net' => $sign * $net,
                ];
            }
        }

        return [
            'side' => $side,
            'from' => $from,
            'to' => $to,
            'item' => $itemId ? Item::find($itemId) : null,
            'warehouse' => $warehouseId ? Warehouse::find($warehouseId) : null,
            'rows' => $rows,
            'invoice_count' => $invoices->count(),
            'normal_quantity' => round($normalQuantity, 3),
            'return_quantity' => round($returnQuantity, 3),
            'net_quantity' => round($normalQuantity - $returnQuantity, 3),
            'normal_total' => round($normalTotal, 2),
            'return_total' => round($returnTotal, 2),
            'net_total' => round($normalTotal - $returnTotal, 2),
        ];
    }

    public function partyItemInvoicesReport(string $side, int $partyId, int $itemId, string $from, string $to): array
    {
        [$types, $returnType] = match ($side) {
            'sales' => [['sale', 'sreturn'], 'sreturn'],
            'purchases' => [['purchase', 'preturn'], 'preturn'],
            default => throw new \InvalidArgumentException('Report side must be sales or purchases.'),
        };

        $invoices = Invoice::with(['party', 'warehouse', 'lines.item'])
            ->where('party_id', $partyId)
            ->whereIn('type', $types)
            ->where('status', 'posted')
            ->whereBetween('date', [$from, $to])
            ->whereHas('lines', fn ($lines) => $lines->where('item_id', $itemId))
            ->orderBy('date')
            ->orderBy('no')
            ->get();

        $rows = [];
        $normalQuantity = $returnQuantity = $normalTotal = $returnTotal = 0.0;

        foreach ($invoices as $invoice) {
            $lines = $invoice->lines;
            $lineSubtotal = (float) $lines->sum(fn ($line) => $line->total());
            $lastLineKey = $lines->keys()->last();
            $allocatedInvoiceDiscount = 0.0;

            foreach ($lines as $key => $line) {
                if ((int) $line->item_id !== $itemId) {
                    continue;
                }

                $lineNet = (float) $line->total();
                $invoiceDiscount = $lineSubtotal > 0 && (float) $invoice->discount > 0
                    ? ($key === $lastLineKey
                        ? round((float) $invoice->discount - $allocatedInvoiceDiscount, 2)
                        : round((float) $invoice->discount * $lineNet / $lineSubtotal, 2))
                    : 0.0;
                $allocatedInvoiceDiscount += $invoiceDiscount;

                $isReturn = $invoice->type === $returnType;
                $sign = $isReturn ? -1 : 1;
                $quantity = (float) $line->qty;
                $net = round($lineNet - $invoiceDiscount, 2);

                if ($isReturn) {
                    $returnQuantity += $quantity;
                    $returnTotal += $net;
                } else {
                    $normalQuantity += $quantity;
                    $normalTotal += $net;
                }

                $rows[] = [
                    'invoice' => $invoice,
                    'item' => $line->item,
                    'is_return' => $isReturn,
                    'kind' => Invoice::TYPES[$invoice->type]['one'],
                    'quantity' => $sign * $quantity,
                    'price' => (float) $line->price,
                    'line_discount' => (float) $line->discount,
                    'invoice_discount' => $invoiceDiscount,
                    'net' => $sign * $net,
                ];
            }
        }

        return [
            'rows' => $rows,
            'party' => Party::find($partyId),
            'item' => Item::find($itemId),
            'invoice_count' => $invoices->count(),
            'normal_quantity' => round($normalQuantity, 3),
            'return_quantity' => round($returnQuantity, 3),
            'net_quantity' => round($normalQuantity - $returnQuantity, 3),
            'normal_total' => round($normalTotal, 2),
            'return_total' => round($returnTotal, 2),
            'net_total' => round($normalTotal - $returnTotal, 2),
        ];
    }

    /** الفواتير التي عُدّلت (للرقابة) */
    public function modifiedInvoices(): array
    {
        return ActivityLog::with('user')->where('loggable_type', (new Invoice)->getMorphClass())->where('action', 'تعديل')->latest()->get()
            ->map(fn ($l) => ['log' => $l, 'invoice' => Invoice::with('party')->find($l->loggable_id)])->all();
    }
}
