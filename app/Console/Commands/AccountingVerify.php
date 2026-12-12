<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Treasury;
use App\Models\TreasuryTransaction;
use App\Models\Warehouse;
use Illuminate\Console\Command;

/** فحص سلامة الأرصدة: php artisan accounting:verify */
class AccountingVerify extends Command
{
    protected $signature = 'accounting:verify';
    protected $description = 'التحقق من تطابق أرصدة المخازن والخزائن مع الحركات';

    public function handle(): int
    {
        $bad = 0;
        foreach (Stock::with(['item', 'warehouse'])->get() as $s) {
            $net = \App\Models\StockMovement::where('item_id', $s->item_id)->where('warehouse_id', $s->warehouse_id)->get()
                ->sum(fn ($m) => $m->direction === 'in' ? (float) $m->qty : -(float) $m->qty);
            if (abs($net - (float) $s->qty) > 0.0005) {
                $this->error("اختلاف رصيد {$s->item->name} في {$s->warehouse->name}: المخزن {$s->qty} والحركات {$net}");
                $bad++;
            }
        }
        foreach (Warehouse::where('is_trade', true)->get() as $w) {
            if (Stock::where('warehouse_id', $w->id)->where('qty', '!=', 0)->exists()) {
                $this->error("مخزن النشاط التجاري «{$w->name}» رصيده ليس صفرًا");
                $bad++;
            }
        }
        foreach (Treasury::all() as $t) {
            if ($t->balance() < -0.005) {
                $this->error("رصيد الخزينة {$t->name} سالب");
                $bad++;
            }
        }
        $this->info($bad ? "تم العثور على $bad مشكلة" : 'كل الأرصدة سليمة');

        return $bad ? self::FAILURE : self::SUCCESS;
    }
}
