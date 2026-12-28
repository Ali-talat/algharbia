<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Item;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;

class StockService
{
    /** الفواتير التي لا تؤثر في المخزون: الإشعارات ومخزن النشاط التجاري */
    public function skips(Invoice $inv): bool
    {
        if ($inv->isNote() || ! $inv->warehouse_id) {
            return true;
        }
        $inv->loadMissing('warehouse');

        return (bool) $inv->warehouse?->is_trade;
    }

    public function apply(Invoice $inv): void
    {
        if ($this->skips($inv)) {
            return;
        }
        $inv->loadMissing('lines');
        foreach ($inv->lines as $l) {
            $this->move($l->item_id, $inv->warehouse_id, $inv->id, $inv->date->toDateString(), $inv->stockOut() ? 'out' : 'in', (float) $l->qty, 'invoice', null);
        }
    }

    /** عكس حركات الفاتورة بحركة مقابلة (لا تُحذف الحركات الأصلية) */
    public function reverse(Invoice $inv): void
    {
        $rows = StockMovement::where('invoice_id', $inv->id)->where('kind', 'invoice')
            ->whereDoesntHave('reversals')->get();
        foreach ($rows as $m) {
            $this->move($m->item_id, $m->warehouse_id, $inv->id, $m->date->toDateString(), $m->direction === 'in' ? 'out' : 'in', (float) $m->qty, 'reversal', $m->id);
        }
    }

    private function move(int $itemId, int $whId, ?int $invId, string $date, string $dir, float $qty, string $kind, ?int $reversalOf): void
    {
        $stock = Stock::firstOrCreate(['item_id' => $itemId, 'warehouse_id' => $whId], ['qty' => 0]);
        $stock->qty = round((float) $stock->qty + ($dir === 'in' ? $qty : -$qty), 3);
        $stock->save();
        StockMovement::create([
            'item_id' => $itemId, 'warehouse_id' => $whId, 'invoice_id' => $invId, 'date' => $date,
            'direction' => $dir, 'qty' => $qty, 'kind' => $kind, 'reversal_of' => $reversalOf,
        ]);
    }

    public function qty(int $itemId, ?int $warehouseId = null): float
    {
        $q = Stock::where('item_id', $itemId);
        if ($warehouseId) {
            $q->where('warehouse_id', $warehouseId);
        }

        return round((float) $q->sum('qty'), 3);
    }

    /** نقص الكمية المتاحة: يرجع قائمة نصوص للتأكيد ولا يمنع الحفظ */
    public function shortages(string $type, ?int $warehouseId, array $lines, ?Invoice $editing = null): array
    {
        if (! in_array($type, ['sale', 'preturn'], true) || ! $warehouseId || Warehouse::find($warehouseId)?->is_trade) {
            return [];
        }
        $need = [];
        foreach ($lines as $l) {
            $need[$l['item_id']] = ($need[$l['item_id']] ?? 0) + (float) $l['qty'];
        }
        $out = [];
        foreach ($need as $itemId => $q) {
            $have = $this->qty((int) $itemId, $warehouseId);
            if ($editing && $editing->status === 'posted' && (int) $editing->warehouse_id === $warehouseId && $editing->type === $type) {
                $have += (float) $editing->lines->where('item_id', $itemId)->sum('qty'); // الكمية المحجوزة بالفاتورة نفسها
            }
            if ($q > $have + 0.0005) {
                $out[] = 'لا توجد كمية متاحة كافية من «'.Item::find($itemId)?->name.'» (المتاح '.rtrim(rtrim(number_format($have, 3), '0'), '.').' والمطلوب '.rtrim(rtrim(number_format($q, 3), '0'), '.').')';
            }
        }

        return $out;
    }
}
