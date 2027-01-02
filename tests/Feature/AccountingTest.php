<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\Party;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Treasury;
use App\Models\TreasuryTransaction;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Warehouse;
use App\Livewire\InvoiceEntry;
use App\Livewire\DocumentViewer;
use App\Livewire\VoucherEntry;
use App\Services\InvoiceService;
use App\Services\PartyLedger;
use App\Services\ReportService;
use App\Services\StockService;
use App\Services\VoucherService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $raw;
    private Warehouse $trade;
    private Treasury $main;
    private Party $client;
    private Party $supplier;
    private Item $corn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
        $this->raw = Warehouse::where('name', 'مخزن الخامات')->first();
        $this->trade = Warehouse::where('is_trade', true)->first();
        $this->main = Treasury::first();
        $this->client = Party::where('code', '4')->first();
        $this->supplier = Party::where('code', '1')->first();
        $this->corn = Item::first();
    }

    private function inv(): InvoiceService
    {
        return app(InvoiceService::class);
    }

    private function line(float $q, float $p, ?Item $i = null): array
    {
        return ['item_id' => ($i ?? $this->corn)->id, 'qty' => $q, 'price' => $p, 'discount' => 0];
    }

    private function purchase(float $q, float $p, array $extra = []): Invoice
    {
        return $this->inv()->create($extra + ['type' => 'purchase', 'date' => '2026-10-01', 'party_id' => $this->supplier->id, 'warehouse_id' => $this->raw->id, 'lines' => [$this->line($q, $p)]]);
    }

    private function sale(float $q, float $p, array $extra = []): Invoice
    {
        return $this->inv()->create($extra + ['type' => 'sale', 'date' => '2026-10-02', 'party_id' => $this->client->id, 'warehouse_id' => $this->raw->id, 'lines' => [$this->line($q, $p)]]);
    }

    public function test_invoice_date_defaults_to_today_when_rendered(): void
    {
        $this->get(route('invoices.create', 'purchase'))
            ->assertOk()
            ->assertSee('data-date-display', false)
            ->assertSee('name="date"', false)
            ->assertSee('data-date-iso', false)
            ->assertSee('value="'.now()->format('d/m/Y').'"', false)
            ->assertSee('type="date" data-date-picker', false);
    }

    public function test_dashboard_treasury_statement_uses_the_pinned_business_date_for_a_single_day(): void
    {
        $businessDate = '2026-12-15';

        $this->withSession([\App\Services\BusinessDate::SESSION_KEY => $businessDate])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(
                'treasury_id='.$this->main->id.'&from='.$businessDate.'&to='.$businessDate,
                false
            );
    }

    public function test_invoice_party_field_uses_search_options_instead_of_datalist(): void
    {
        $this->get(route('invoices.create', 'purchase'))
            ->assertOk()
            ->assertSee('invoice-party-options', false)
            ->assertSee('class="card invoice-header-card"', false)
            ->assertSee('class="grid invoice-header-grid"', false)
            ->assertSee('invoice-party-add-action', false)
            ->assertSee('ابحث بالاسم أو الكود', false)
            ->assertDontSee('list="party-options"', false);
    }

    public function test_invoice_item_fields_have_mobile_labels_and_large_inputs(): void
    {
        $this->get(route('invoices.create', 'purchase'))
            ->assertOk()
            ->assertSee('data-label="كود الصنف"', false)
            ->assertSee('data-label="اسم الصنف"', false)
            ->assertSee('data-label="الكمية"', false)
            ->assertSee('data-label="السعر"', false)
            ->assertSee('data-label="الخصم"', false);
    }

    public function test_voucher_date_is_initialized_and_reset_in_the_browser(): void
    {
        Livewire::test(VoucherEntry::class, ['type' => 'receipt'])
            ->assertSee('data-voucher-date', false)
            ->assertSee('voucher-date-reset', false)
            ->assertSee('wire:model="date"', false)
            ->assertSee('data-date-display', false)
            ->assertSet('date', now()->toDateString())
            ->set('date', '2026-12-16')
            ->assertSet('date', '2026-12-16');
    }

    public function test_stock_goes_up_on_purchase_and_down_on_sale_and_back_on_cancel(): void
    {
        $this->purchase(1000, 10);
        $this->assertEquals(1000, app(StockService::class)->qty($this->corn->id));
        $s = $this->sale(300, 12);
        $this->assertEquals(700, app(StockService::class)->qty($this->corn->id));
        $this->inv()->cancel($s, 'خطأ');
        $this->assertEquals(1000, app(StockService::class)->qty($this->corn->id));
        $this->assertSame('cancelled', $s->fresh()->status);
    }

    public function test_new_item_is_added_to_selected_warehouse_and_inventory_balances_are_grouped(): void
    {
        $this->post(route('items.store'), [
            'name' => 'صنف اختبار المخزن',
            'category' => 'اختبار',
            'unit' => 'كجم',
            'min_qty' => 0,
            'warehouse_id' => $this->raw->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $item = Item::where('name', 'صنف اختبار المخزن')->firstOrFail();
        $this->assertDatabaseHas('stocks', [
            'item_id' => $item->id,
            'warehouse_id' => $this->raw->id,
            'qty' => 0,
        ]);

        $otherWarehouse = Warehouse::create(['code' => '999', 'name' => 'مخزن إضافي']);
        Stock::where('item_id', $item->id)->where('warehouse_id', $this->raw->id)->update(['qty' => 12]);
        Stock::create(['item_id' => $item->id, 'warehouse_id' => $otherWarehouse->id, 'qty' => 3]);
        $this->post(route('items.store'), [
            'name' => 'صنف خاص بالمخزن الخام',
            'category' => 'اختبار',
            'unit' => 'كجم',
            'min_qty' => 0,
            'warehouse_id' => $this->raw->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $rawOnlyItem = Item::where('name', 'صنف خاص بالمخزن الخام')->firstOrFail();
        Stock::where('item_id', $rawOnlyItem->id)->where('warehouse_id', $this->raw->id)->update(['qty' => 7]);

        $allWarehouses = collect(app(ReportService::class)->stockBalances());
        $allItemStock = $allWarehouses->first(fn ($stock) => $stock->item_id === $item->id);
        $this->assertNotNull($allItemStock);
        $this->assertEquals(15, $allItemStock->qty);

        $selectedWarehouse = collect(app(ReportService::class)->stockBalances($this->raw->id));
        $selectedItemStock = $selectedWarehouse->first(fn ($stock) => $stock->item_id === $item->id);
        $this->assertNotNull($selectedItemStock);
        $this->assertEquals(12, $selectedItemStock->qty);

        $this->get(route('items'))
            ->assertOk()
            ->assertDontSee('name="category"', false)
            ->assertDontSee('<th>الفئة</th>', false)
            ->assertSee('اختر المخزن')
            ->assertSee('صنف اختبار المخزن')
            ->assertSee('صنف خاص بالمخزن الخام')
            ->assertSee('15');
        $this->get(route('items', ['warehouse_id' => $this->raw->id]))
            ->assertOk()
            ->assertSee('صنف خاص بالمخزن الخام')
            ->assertSee('12')
            ->assertSee('7');
        $this->get(route('items', ['warehouse_id' => $otherWarehouse->id]))
            ->assertOk()
            ->assertSee('صنف اختبار المخزن')
            ->assertSee('3')
            ->assertDontSee('صنف خاص بالمخزن الخام');
        $this->get(route('items', ['q' => 'صنف خاص']))
            ->assertOk()
            ->assertSee('صنف خاص بالمخزن الخام')
            ->assertDontSee('صنف اختبار المخزن');
        $this->get(route('items', ['q' => (string) $item->code, 'warehouse_id' => $this->raw->id]))
            ->assertOk()
            ->assertSee($item->name)
            ->assertDontSee('صنف خاص بالمخزن الخام');
        $this->get(route('items', ['warehouse_id' => $this->raw->id]))
            ->assertOk()
            ->assertSee('items-search-combobox', false)
            ->assertSee('items-search-options', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('لا توجد أصناف مطابقة')
            ->assertSee($item->name);
        $this->get(route('reports.show', ['key' => 'stock_balances', 'run' => 1, 'warehouse_id' => $this->raw->id]))
            ->assertOk()
            ->assertSee('الرصيد المتاح')
            ->assertSee('صنف اختبار المخزن');
    }

    public function test_item_list_is_sorted_alphabetically_by_name(): void
    {
        Item::create(['code' => '910', 'name' => 'جيم صنف', 'unit' => 'كجم']);
        Item::create(['code' => '909', 'name' => 'ألف صنف', 'unit' => 'كجم']);
        Item::create(['code' => '908', 'name' => 'باء صنف', 'unit' => 'كجم']);

        $html = $this->get(route('items'))->assertOk()->getContent();
        $namePositions = array_map(
            fn ($name) => strpos($html, $name),
            ['ألف صنف', 'باء صنف', 'جيم صنف']
        );
        $sortedPositions = $namePositions;
        sort($sortedPositions);

        $this->assertSame($sortedPositions, $namePositions);
    }

    public function test_stock_balances_are_sorted_alphabetically_by_item_name(): void
    {
        $items = [
            Item::create(['code' => '910', 'name' => 'جيم جرد اختبار', 'unit' => 'كجم']),
            Item::create(['code' => '909', 'name' => 'ألف جرد اختبار', 'unit' => 'كجم']),
            Item::create(['code' => '908', 'name' => 'باء جرد اختبار', 'unit' => 'كجم']),
        ];

        foreach ($items as $item) {
            Stock::create(['item_id' => $item->id, 'warehouse_id' => $this->raw->id, 'qty' => 1]);
        }

        $names = collect(app(ReportService::class)->stockBalances($this->raw->id))
            ->pluck('item.name')
            ->filter(fn ($name) => str_contains($name, 'جرد اختبار'))
            ->values()
            ->all();

        $this->assertSame(['ألف جرد اختبار', 'باء جرد اختبار', 'جيم جرد اختبار'], $names);
    }

    public function test_sale_beyond_stock_is_allowed_but_warns(): void
    {
        $w = $this->inv()->warnings(['type' => 'sale', 'date' => '2026-10-02', 'party_id' => $this->client->id, 'warehouse_id' => $this->raw->id, 'lines' => [$this->line(50, 10)]]);
        $this->assertNotEmpty(array_filter($w, fn ($m) => str_contains($m, 'لا توجد كمية متاحة كافية')));
        $this->sale(50, 10); // لا يُمنع
        $this->assertEquals(-50, app(StockService::class)->qty($this->corn->id));
    }

    public function test_editing_sale_warning_counts_its_existing_quantity_in_available_stock(): void
    {
        $this->purchase(3000, 10);
        $sale = $this->sale(2000, 12);
        $component = Livewire::test(InvoiceEntry::class, ['type' => 'sale']);

        $payload = [
            'type' => 'sale',
            'date' => '2026-10-02',
            'party_id' => $this->client->id,
            'warehouse_id' => $this->raw->id,
            'editing' => $sale->id,
            'lines' => [$this->line(2000, 12)],
        ];

        $component->call('check', $payload)->assertReturned([]);

        $payload['lines'] = [$this->line(3001, 12)];
        $component->call('check', $payload)->assertReturned([
            'لا توجد كمية متاحة كافية من «'.$this->corn->name.'» (المتاح 3,000 والمطلوب 3,001) — هل أنت متأكد؟',
        ]);
    }

    public function test_zero_price_allowed_with_warning(): void
    {
        $w = $this->inv()->warnings(['type' => 'purchase', 'date' => '2026-10-02', 'party_id' => $this->supplier->id, 'warehouse_id' => $this->raw->id, 'lines' => [$this->line(5, 0)]]);
        $this->assertNotEmpty(array_filter($w, fn ($m) => str_contains($m, 'بدون سعر')));
        $this->assertEquals(0, $this->purchase(5, 0)->total());
    }

    public function test_negative_prices_and_discounts_are_rejected(): void
    {
        $base = [
            'type' => 'purchase',
            'date' => '2026-10-01',
            'party_id' => $this->supplier->id,
            'warehouse_id' => $this->raw->id,
            'lines' => [$this->line(5, 10)],
        ];
        $cases = [
            [['lines' => [['item_id' => $this->corn->id, 'qty' => 5, 'price' => -1, 'discount' => 0]]], 'lines.0.price'],
            [['lines' => [['item_id' => $this->corn->id, 'qty' => 5, 'price' => 10, 'discount' => -1]]], 'lines.0.discount'],
            [['discount' => -1], 'discount'],
        ];

        foreach ($cases as [$overrides, $errorKey]) {
            try {
                $this->inv()->create(array_replace($base, $overrides));
                $this->fail("Expected {$errorKey} to be rejected.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($errorKey, $exception->errors());
            }
        }
    }

    public function test_controller_and_livewire_ignore_client_internal_invoice_fields(): void
    {
        $actor = auth()->user();
        $purchase = $this->purchase(5, 10);
        $common = [
            'type' => 'sale',
            'date' => '2026-10-02',
            'party_id' => $this->client->id,
            'warehouse_id' => $this->trade->id,
            'payment_type' => 'credit',
            'lines' => [$this->line(1, 10)],
            'discount' => 0,
            '_internal' => true,
            'linked_invoice_id' => $purchase->id,
        ];

        $this->from(route('invoices.create', 'sale'))
            ->post(route('invoices.store'), $common)
            ->assertSessionHasErrors('warehouse_id');

        $this->actingAs($actor)
            ->post(route('invoices.store'), array_replace($common, ['warehouse_id' => $this->raw->id]))
            ->assertRedirect();
        $controllerInvoice = Invoice::where('type', 'sale')->latest('id')->firstOrFail();
        $this->assertNull($controllerInvoice->linked_invoice_id);

        $livewire = Livewire::actingAs($actor)
            ->test(InvoiceEntry::class, ['type' => 'sale'])
            ->call('store', $common)
            ->assertReturned(['errors' => ['warehouse_id' => ['لا يُباع مباشرة من مخزن النشاط التجاري؛ يتم البيع من داخل فاتورة الشراء.']]]);
        $livewire->call('store', array_replace($common, ['warehouse_id' => $this->raw->id]));
        $livewireInvoice = Invoice::where('type', 'sale')->latest('id')->firstOrFail();
        $this->assertNull($livewireInvoice->linked_invoice_id);
    }

    public function test_discount_larger_than_total_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->purchase(10, 10, ['discount' => 500]);
    }

    public function test_cash_sale_increases_treasury_with_explanatory_note_and_cancel_reverses(): void
    {
        $before = $this->main->balance();
        $s = $this->sale(100, 12, ['payment_type' => 'cash', 'treasury_id' => $this->main->id]);
        $this->assertEquals($before + 1200, $this->main->fresh()->balance());
        $note = $this->main->transactions()->latest('id')->first()->note;
        $this->assertStringContainsString('مبلغ من فاتورة بيع رقم '.$s->no, $note);
        $this->inv()->cancel($s, 'إلغاء');
        $this->assertEquals($before, $this->main->fresh()->balance());
    }

    public function test_partial_payment_leaves_remaining_on_account(): void
    {
        $s = $this->sale(100, 10, ['payment_type' => 'partial', 'treasury_id' => $this->main->id, 'paid_amount' => 400]);
        $this->assertEquals(400, (float) $s->paid_amount);
        $this->assertEquals(600, app(PartyLedger::class)->balance($this->client));
    }

    public function test_cash_purchase_blocked_when_treasury_cannot_cover(): void
    {
        $this->expectException(ValidationException::class);
        $this->purchase(100000, 100, ['payment_type' => 'cash', 'treasury_id' => $this->main->id]); // 10,000,000 > رصيد الخزينة
    }

    public function test_edit_invoice_reapplies_stock_and_treasury(): void
    {
        $s = $this->sale(100, 10, ['payment_type' => 'cash', 'treasury_id' => $this->main->id]);
        $before = $this->main->fresh()->balance();
        $this->inv()->update($s, ['date' => '2026-10-02', 'party_id' => $this->client->id, 'warehouse_id' => $this->raw->id, 'payment_type' => 'cash', 'treasury_id' => $this->main->id, 'lines' => [$this->line(40, 10)]]);
        $this->assertEquals(-40, app(StockService::class)->qty($this->corn->id));
        $this->assertEquals($before - 1000 + 400, $this->main->fresh()->balance());
        $this->assertDatabaseHas('activity_logs', ['loggable_id' => $s->id, 'action' => 'تعديل']);
    }

    public function test_editing_and_cancelling_old_cash_sale_keeps_period_reports_balanced(): void
    {
        $date = now()->subDays(30)->toDateString();
        $beforeTreasury = $this->main->balance();
        $beforeStock = app(StockService::class)->qty($this->corn->id, $this->raw->id);

        $sale = $this->sale(100, 10, [
            'date' => $date,
            'payment_type' => 'cash',
            'treasury_id' => $this->main->id,
        ]);
        $this->inv()->update($sale, [
            'date' => $date,
            'party_id' => $this->client->id,
            'warehouse_id' => $this->raw->id,
            'payment_type' => 'cash',
            'treasury_id' => $this->main->id,
            'lines' => [$this->line(40, 10)],
        ]);
        $this->inv()->cancel($sale, 'إلغاء اختبار');

        $this->assertEquals($beforeTreasury, $this->main->fresh()->balance());
        $this->assertEquals($beforeStock, app(StockService::class)->qty($this->corn->id, $this->raw->id));
        $transactions = TreasuryTransaction::where('source_type', 'invoice')->where('source_id', $sale->id)->get();
        $movements = StockMovement::where('invoice_id', $sale->id)->get();
        $this->assertCount(4, $transactions);
        $this->assertCount(4, $movements);
        $this->assertTrue($transactions->every(fn ($transaction) => $transaction->date->toDateString() === $date));
        $this->assertTrue($movements->every(fn ($movement) => $movement->date->toDateString() === $date));

        $treasuryStatement = app(ReportService::class)->treasuryStatement($this->main, $date, $date);
        $this->assertEquals($treasuryStatement['open'], $treasuryStatement['close']);
        $this->assertSame([], $treasuryStatement['rows']);

        $itemCard = app(ReportService::class)->itemCard($this->corn, $date, $date, $this->raw->id);
        $this->assertSame([], $itemCard['rows']);
        $this->assertEquals(0, $itemCard['in']);
        $this->assertEquals(0, $itemCard['out']);
        $this->assertEquals(0, $itemCard['in_value']);
        $this->assertEquals(0, $itemCard['out_value']);
    }

    public function test_reversal_date_migration_corrects_old_rows_without_deleting_them(): void
    {
        $date = now()->subDays(30)->toDateString();
        $sale = $this->sale(2, 10, [
            'date' => $date,
            'payment_type' => 'cash',
            'treasury_id' => $this->main->id,
        ]);
        $transaction = TreasuryTransaction::where('source_type', 'invoice')->where('source_id', $sale->id)->firstOrFail();
        $movement = StockMovement::where('invoice_id', $sale->id)->firstOrFail();
        TreasuryTransaction::create([
            'treasury_id' => $transaction->treasury_id,
            'date' => now()->toDateString(),
            'direction' => 'out',
            'amount' => $transaction->amount,
            'source_type' => 'invoice',
            'source_id' => $sale->id,
            'reversal_of' => $transaction->id,
        ]);
        StockMovement::create([
            'item_id' => $movement->item_id,
            'warehouse_id' => $movement->warehouse_id,
            'invoice_id' => $sale->id,
            'date' => now()->toDateString(),
            'direction' => 'in',
            'qty' => $movement->qty,
            'kind' => 'reversal',
            'reversal_of' => $movement->id,
        ]);

        $migration = require database_path('migrations/2026_12_28_000001_correct_reversal_movement_dates.php');
        $migration->up();

        $this->assertCount(2, TreasuryTransaction::where('source_type', 'invoice')->where('source_id', $sale->id)->get());
        $this->assertCount(2, StockMovement::where('invoice_id', $sale->id)->get());
        $this->assertSame($date, TreasuryTransaction::findOrFail($transaction->id)->date->toDateString());
        $this->assertSame($date, TreasuryTransaction::where('reversal_of', $transaction->id)->firstOrFail()->date->toDateString());
        $this->assertSame($date, StockMovement::findOrFail($movement->id)->date->toDateString());
        $this->assertSame($date, StockMovement::where('reversal_of', $movement->id)->firstOrFail()->date->toDateString());
    }

    public function test_invoice_show_displays_creator_and_latest_editor(): void
    {
        $creator = User::firstOrFail();
        $invoice = $this->sale(2, 10);
        $createdAt = $invoice->created_at->format('d/m/Y H:i');

        $this->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('invoice-printable', false)
            ->assertSee('print-document-title', false)
            ->assertSee('أضافها')
            ->assertSee($creator->name)
            ->assertSee('تاريخ الإضافة: '.$createdAt)
            ->assertDontSee('عدلها');

        $purchase = $this->purchase(2, 10);
        $this->get(route('invoices.show', $purchase))
            ->assertOk()
            ->assertSee('أضافها')
            ->assertDontSee('عدلها')
            ->assertSee($creator->name);

        $editor = User::create([
            'name' => 'مستخدم عدّل الفاتورة',
            'email' => 'invoice-editor@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);
        $this->actingAs($editor);
        $this->inv()->update($invoice, [
            'type' => 'sale',
            'date' => $invoice->date->toDateString(),
            'party_id' => $this->client->id,
            'warehouse_id' => $this->raw->id,
            'payment_type' => 'credit',
            'lines' => [$this->line(2, 10)],
        ]);
        $editedAt = ActivityLog::where('loggable_type', $invoice->getMorphClass())
            ->where('loggable_id', $invoice->id)
            ->where('action', 'تعديل')
            ->latest('id')
            ->firstOrFail()
            ->created_at
            ->format('d/m/Y H:i');

        $this->actingAs($creator)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('أضافها')
            ->assertSee($creator->name)
            ->assertSee('عدلها')
            ->assertSee($editor->name)
            ->assertSee('تاريخ آخر تعديل: '.$editedAt)
            ->assertDontSee('لم يتم تعديل الفاتورة');
    }

    public function test_party_is_customer_and_supplier_in_one_ledger_and_voucher_settles(): void
    {
        $this->purchase(100, 10, ['party_id' => $this->client->id]); // اشترينا منه: له 1000
        $this->sale(50, 12); // بعنا له: عليه 600
        $ledger = app(PartyLedger::class);
        $this->assertEquals(-400, $ledger->balance($this->client));
        app(VoucherService::class)->create(['type' => 'payment', 'date' => '2026-10-03', 'party_id' => $this->client->id, 'treasury_id' => $this->main->id, 'amount' => 400, 'pay_method' => 'cash']);
        $this->assertEquals(0, $ledger->balance($this->client));
    }

    public function test_party_balances_use_debit_and_credit_labels(): void
    {
        $this->sale(10, 10);
        $this->purchase(10, 10);

        $this->get('/parties')
            ->assertOk()
            ->assertSee('مدين')
            ->assertSee('دائن')
            ->assertSee('party-balance--debit', false)
            ->assertSee('party-balance--credit', false)
            ->assertDontSee('عليه');

        $this->get(route('reports.show', [
            'key' => 'party_statement',
            'run' => 1,
            'party_id' => $this->client->id,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]))
            ->assertOk()
            ->assertSee('name="from"', false)
            ->assertSee('value="01/10/2026"', false)
            ->assertSee('name="to"', false)
            ->assertSee('value="31/10/2026"', false)
            ->assertSee('مدين')
            ->assertSee('party-statement-total--debit', false)
            ->assertSee('party-statement-total--credit', false)
            ->assertDontSee('عليه');

        $this->get(route('reports.show', [
            'key' => 'party_statement',
            'run' => 1,
            'party_id' => $this->supplier->id,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]))
            ->assertOk()
            ->assertSee('دائن');

        $this->get(route('reports.show', ['key' => 'party_balances', 'run' => 1]))
            ->assertOk()
            ->assertSee('party-balance-total--debit', false)
            ->assertSee('party-balance-total--credit', false);
    }

    public function test_party_list_can_filter_debtors_and_creditors(): void
    {
        $this->sale(10, 10);
        $this->purchase(10, 10);

        $this->get(route('parties', ['balance' => 'debtors']))
            ->assertOk()
            ->assertSee($this->client->name)
            ->assertDontSee($this->supplier->name)
            ->assertSee('id="party-list-search-results"', false)
            ->assertSee('value="debtors" selected', false);

        $this->get(route('parties', ['balance' => 'creditors']))
            ->assertOk()
            ->assertSee($this->supplier->name)
            ->assertDontSee($this->client->name)
            ->assertSee('value="creditors" selected', false);
    }

    public function test_party_list_orders_by_activity_count_then_latest_activity(): void
    {
        $moreActive = Party::create(['code' => '900', 'name' => 'جهة نشاط كثير']);
        $recent = Party::create(['code' => '901', 'name' => 'جهة نشاط حديث']);
        $older = Party::create(['code' => '902', 'name' => 'جهة نشاط أقدم']);
        $inactive = Party::create(['code' => '903', 'name' => 'جهة بلا نشاط']);

        foreach ([
            [$moreActive, '2026-12-01 10:00:00', 'invoice'],
            [$moreActive, '2026-12-02 10:00:00', 'voucher'],
            [$recent, '2026-12-20 10:00:00', 'invoice'],
            [$older, '2026-12-10 10:00:00', 'invoice'],
        ] as [$party, $activityAt, $type]) {
            if ($type === 'invoice') {
                Invoice::create([
                    'type' => 'sale',
                    'no' => 9100 + $party->id + (int) substr($activityAt, 8, 2),
                    'date' => substr($activityAt, 0, 10),
                    'party_id' => $party->id,
                    'warehouse_id' => $this->raw->id,
                    'payment_type' => 'credit',
                    'created_at' => $activityAt,
                    'updated_at' => $activityAt,
                ]);
            } else {
                Voucher::create([
                    'type' => 'receipt',
                    'no' => 9200 + $party->id,
                    'date' => substr($activityAt, 0, 10),
                    'party_id' => $party->id,
                    'treasury_id' => $this->main->id,
                    'amount' => 10,
                    'pay_method' => 'cash',
                    'created_at' => $activityAt,
                    'updated_at' => $activityAt,
                ]);
            }
        }

        $html = $this->get(route('parties'))->assertOk()->getContent();
        $this->assertTrue(strpos($html, $moreActive->name) < strpos($html, $recent->name));
        $this->assertTrue(strpos($html, $recent->name) < strpos($html, $older->name));
        $this->assertTrue(strpos($html, $older->name) < strpos($html, $inactive->name));
    }

    public function test_party_creation_form_appears_above_search_and_list(): void
    {
        $html = $this->get(route('parties'))->assertOk()->getContent();

        $this->assertTrue(strpos($html, 'party-create-form') < strpos($html, 'party-search-form'));
        $this->assertTrue(strpos($html, 'party-search-form') < strpos($html, 'party-list-card'));
        $this->assertStringContainsString('class="btn party-save-button"', $html);
        $this->assertStringContainsString('<span aria-hidden="true">+</span> حفظ', $html);
    }

    public function test_cheque_affects_treasury_only_when_cleared(): void
    {
        $before = $this->main->balance();
        $v = app(VoucherService::class)->create(['type' => 'receipt', 'date' => '2026-10-03', 'party_id' => $this->client->id, 'treasury_id' => $this->main->id, 'amount' => 700,
            'pay_method' => 'check', 'cheque_no' => '123', 'cheque_due' => '2026-11-01', 'cheque_status' => 'pending']);
        $this->assertEquals($before, $this->main->fresh()->balance());
        app(VoucherService::class)->setChequeStatus($v, 'cleared');
        $this->assertEquals($before + 700, $this->main->fresh()->balance());
        app(VoucherService::class)->setChequeStatus($v->fresh(), 'rejected');
        $this->assertEquals($before, $this->main->fresh()->balance());
    }

    public function test_trade_purchase_creates_linked_sale_and_keeps_balance_zero(): void
    {
        $p = $this->inv()->create(['type' => 'purchase', 'date' => '2026-10-05', 'party_id' => $this->supplier->id, 'warehouse_id' => $this->trade->id,
            'lines' => [$this->line(200, 10)], 'sale' => ['party_id' => $this->client->id, 'lines' => [$this->line(200, 12)]]]);
        $sale = $p->children->first();
        $this->assertNotNull($sale);
        $this->assertSame('sale', $sale->type);
        $this->assertEquals(2400, $sale->total());
        $this->assertEquals($p->id, $sale->linked_invoice_id);
        $this->assertEquals(0, app(StockService::class)->qty($this->corn->id, $this->trade->id));
        // مدين العميل بقيمة البيع ودائن المورد بقيمة الشراء
        $this->assertEquals(2400, app(PartyLedger::class)->balance($this->client));
        $this->assertEquals(-2000, app(PartyLedger::class)->balance($this->supplier));

        $this->inv()->cancel($p, 'إلغاء');
        $this->assertSame('cancelled', $sale->fresh()->status);
    }

    public function test_linked_sale_warehouse_is_locked_when_editing(): void
    {
        $purchase = $this->inv()->create([
            'type' => 'purchase',
            'date' => '2026-10-05',
            'party_id' => $this->supplier->id,
            'warehouse_id' => $this->trade->id,
            'lines' => [$this->line(10, 10)],
            'sale' => ['party_id' => $this->client->id, 'lines' => [$this->line(10, 12)]],
        ]);
        $sale = $purchase->children->firstOrFail();

        $this->get(route('invoices.edit', $sale))
            ->assertOk()
            ->assertSee('name="warehouse_id" x-model="wh" required disabled', false)
            ->assertSee('name="warehouse_id" value="'.$this->trade->id.'"', false);

        $data = [
            'date' => '2026-10-05',
            'party_id' => $this->client->id,
            'warehouse_id' => $this->trade->id,
            'payment_type' => 'credit',
            'lines' => [$this->line(10, 12)],
        ];
        $this->inv()->update($sale, $data);
        $this->assertSame($this->trade->id, $sale->fresh()->warehouse_id);

        $this->expectException(ValidationException::class);
        $data['warehouse_id'] = $this->raw->id;
        $this->inv()->update($sale->fresh(), $data);
    }

    public function test_purchase_viewer_shows_reference_and_linked_sale_number_for_trade_warehouses(): void
    {
        $farm = Warehouse::where('name', 'مخزن المزارع')->firstOrFail();

        foreach ([$this->trade, $farm] as $warehouse) {
            $reference = 'مرجع-'.$warehouse->code;
            $purchase = $this->inv()->create([
                'type' => 'purchase',
                'date' => '2026-10-05',
                'party_id' => $this->supplier->id,
                'warehouse_id' => $warehouse->id,
                'ref_no' => $reference,
                'lines' => [$this->line(200, 10)],
                'sale' => ['party_id' => $this->client->id, 'lines' => [$this->line(200, 12)]],
            ]);
            $sale = $purchase->children()->where('type', 'sale')->firstOrFail();

            $this->get(route('invoices.show', $purchase))
                ->assertOk()
                ->assertSee('الرقم المرجعي')
                ->assertSee($reference);

            Livewire::test(DocumentViewer::class)
                ->call('openDocument', 'invoice', $purchase->id)
                ->assertSee($reference)
                ->assertSee('مرتبط بها فاتورة بيع رقم '.$sale->no)
                ->assertSee('الفاتورة المرتبطة')
                ->assertSee('الرقم المرجعي')
                ->assertSee('wire:click.stop="openLinkedInvoice('.$sale->id.')"', false)
                ->call('openLinkedInvoice', $sale->id)
                ->assertSet('linkedDocument.id', $sale->id)
                ->call('closeLinkedDocument')
                ->assertSet('linkedDocument', null)
                ->assertSet('document.id', $purchase->id);

            Livewire::test(DocumentViewer::class)
                ->call('openDocument', 'invoice', $sale->id)
                ->assertSee('مرتبطة بفاتورة الشراء رقم '.$purchase->no)
                ->assertSee('الفاتورة المرتبطة')
                ->assertSee('wire:click.stop="openLinkedInvoice('.$purchase->id.')"', false)
                ->call('openLinkedInvoice', $purchase->id)
                ->assertSet('linkedDocument.id', $purchase->id)
                ->call('closeLinkedDocument')
                ->assertSet('linkedDocument', null);
        }
    }

    public function test_farm_warehouse_uses_trade_purchase_behavior(): void
    {
        $farm = Warehouse::where('name', 'مخزن المزارع')->firstOrFail();
        $this->assertTrue($farm->is_trade);

        $purchase = $this->inv()->create([
            'type' => 'purchase',
            'date' => '2026-10-05',
            'party_id' => $this->supplier->id,
            'warehouse_id' => $farm->id,
            'lines' => [$this->line(200, 10)],
            'sale' => ['party_id' => $this->client->id, 'lines' => [$this->line(200, 12)]],
        ]);

        $this->assertNotNull($purchase->children->first());
        $this->assertEquals(0, app(StockService::class)->qty($this->corn->id, $farm->id));
    }

    public function test_warehouse_codes_have_the_requested_names_and_factory_feed_warehouse_is_removed(): void
    {
        foreach ([
            '3' => 'مخزن النشاط التجاري',
            '4' => 'مخزن المزارع',
            '5' => 'مخزن قباري',
            '6' => 'مخزن المصنع',
        ] as $code => $name) {
            $this->assertDatabaseHas('warehouses', ['code' => $code, 'name' => $name]);
        }

        $this->assertDatabaseMissing('warehouses', ['code' => '7']);
    }

    public function test_trade_edit_updates_linked_sale_and_warnings_detect_mismatch(): void
    {
        $p = $this->inv()->create(['type' => 'purchase', 'date' => '2026-10-05', 'party_id' => $this->supplier->id, 'warehouse_id' => $this->trade->id,
            'lines' => [$this->line(100, 10)], 'sale' => ['party_id' => $this->client->id, 'lines' => [$this->line(100, 11)]]]);
        $w = $this->inv()->tradeIssues([$this->line(100, 10)], [$this->line(90, 8)]);
        $this->assertCount(2, $w); // اختلاف كمية + سعر بيع أقل
        $this->inv()->update($p, ['date' => '2026-10-05', 'party_id' => $this->supplier->id, 'warehouse_id' => $this->trade->id,
            'lines' => [$this->line(150, 10)], 'sale' => ['party_id' => $this->client->id, 'lines' => [$this->line(150, 13)]]]);
        $this->assertEquals(1950, $p->fresh()->children->first()->total());
    }

    public function test_direct_sale_from_trade_warehouse_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->sale(10, 10, ['warehouse_id' => $this->trade->id]);
    }

    public function test_book_totals_between_two_numbers_and_missing_numbers(): void
    {
        $this->purchase(5000, 1);
        $a = $this->sale(100, 1);
        $this->sale(200, 1);
        $c = $this->sale(300, 1);
        $this->inv()->cancel($a, 'خطأ');
        $r = app(ReportService::class)->bookTotals($this->raw->id, 1, 5);
        $this->assertEquals(500, $r['rows'][0]['qty']);
        $this->assertEquals([1, 4, 5], $r['missing']);
        $this->assertEquals(2, $r['count']);
    }

    public function test_book_totals_page_renders_styled_filter_summary_and_results(): void
    {
        $this->purchase(100, 1);
        $sale = $this->sale(2, 10);

        $this->get(route('reports.show', [
            'key' => 'book_totals',
            'run' => 1,
            'warehouse_id' => $this->raw->id,
            'from_no' => $sale->no,
            'to_no' => $sale->no,
        ]))
            ->assertOk()
            ->assertSee('book-totals-filter', false)
            ->assertSee('book-totals-preview-button', false)
            ->assertSee('book-totals-summary', false)
            ->assertSee('book-totals-results', false)
            ->assertSee($this->corn->name)
            ->assertSee('إجمالي الكميات لكل الأصناف');
    }

    public function test_item_card_and_party_statement_build(): void
    {
        $this->purchase(1000, 10);
        $this->sale(100, 12, [
            'payment_type' => 'cash',
            'treasury_id' => $this->main->id,
            'lines' => [['item_id' => $this->corn->id, 'qty' => 100, 'price' => 12, 'discount' => 50]],
        ]);
        $card = app(ReportService::class)->itemCard($this->corn, '2026-10-01', '2026-10-31');
        $this->assertEquals(900, $card['close']);
        $this->assertEquals(900, $card['available']);
        $this->assertSame($this->supplier->name, $card['rows'][0]['seller']);
        $this->assertNull($card['rows'][0]['buyer']);
        $this->assertSame($this->supplier->name, $card['rows'][0]['party']);
        $this->assertEquals(10, $card['rows'][0]['price']);
        $this->assertEquals(10000, $card['rows'][0]['total']);
        $this->assertSame($this->client->name, $card['rows'][1]['buyer']);
        $this->assertSame($this->client->name, $card['rows'][1]['party']);
        $this->assertEquals(12, $card['rows'][1]['price']);
        $this->assertEquals(50, $card['rows'][1]['discount']);
        $this->assertEquals(1200, $card['rows'][1]['total']);
        $st = app(ReportService::class)->partyStatement($this->client, '2026-10-01', '2026-10-31');
        $this->assertEquals(0.0, $st['end']); // بيع نقدي بالكامل
        $this->get(route('reports.show', ['key' => 'item_card', 'run' => 1, 'item_id' => $this->corn->id, 'from' => '2026-10-01', 'to' => '2026-10-31']))
            ->assertOk()
            ->assertSee('الرصيد المتاح الآن')
            ->assertSee($this->supplier->name)
            ->assertSee($this->client->name)
            ->assertSee('item-card-ending', false)
            ->assertSee('report-printable', false)
            ->assertSee('print-document-title', false)
            ->assertSee('item-card-preview-button', false)
            ->assertSee('item-report-search', false)
            ->assertSee('<th class="n">الإجمالي</th>', false)
            ->assertDontSee('<th class="n">الرصيد بعد الحركة</th>', false);
    }

    public function test_party_statement_bottom_shows_current_balance_not_period_total(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-12 12:00:00');
        try {
            $this->sale(10, 10);
            $this->sale(5, 10, ['date' => '2026-11-02']);

            $statement = app(ReportService::class)->partyStatement($this->client, '2026-10-01', '2026-10-31');
            $this->assertEquals(100, $statement['end']);
            $this->assertEquals(150, $statement['current']);

            $this->get(route('reports.show', [
                'key' => 'party_statement',
                'run' => 1,
                'party_id' => $this->client->id,
                'from' => '2026-10-01',
                'to' => '2026-10-31',
            ]))
                ->assertOk()
                ->assertSee('الرصيد النهائي حتى الآن')
                ->assertSee('150 مدين');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_party_statement_document_references_open_invoice_and_voucher_viewers(): void
    {
        $purchase = $this->purchase(100, 10);
        $sale = $this->sale(20, 12);
        $receipt = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-10-03',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 100,
            'pay_method' => 'cash',
        ]);
        $payment = app(VoucherService::class)->create([
            'type' => 'payment',
            'date' => '2026-10-03',
            'party_id' => $this->supplier->id,
            'treasury_id' => $this->main->id,
            'amount' => 50,
            'pay_method' => 'cash',
        ]);

        $clientStatement = $this->get(route('reports.show', [
            'key' => 'party_statement',
            'run' => 1,
            'party_id' => $this->client->id,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]))->assertOk();
        $clientStatement
            ->assertSee('data-open-document="invoice" data-document-id="'.$sale->id.'"', false)
            ->assertSee('data-open-document="voucher" data-document-id="'.$receipt->id.'"', false);

        $this->get(route('reports.show', [
            'key' => 'party_statement',
            'run' => 1,
            'party_id' => $this->supplier->id,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]))
            ->assertOk()
            ->assertSee('data-open-document="invoice" data-document-id="'.$purchase->id.'"', false)
            ->assertSee('data-open-document="voucher" data-document-id="'.$payment->id.'"', false);
    }

    public function test_dashboard_monthly_report_cards_open_searchable_item_report_pages(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('class="stat-icon"', false)
            ->assertSee('<svg', false)
            ->assertSee('panel-heading-icon', false)
            ->assertSee('مبيعات الشهر لصنف محدد')
            ->assertSee(route('reports.sales-by-item'), false)
            ->assertSee('مشتريات الشهر')
            ->assertSee(route('reports.purchases-by-item'), false);

        $this->get(route('reports.sales-by-item'))
            ->assertOk()
            ->assertSee('sales-item-selector-search', false)
            ->assertSee('من تاريخ');

        $this->get(route('reports.purchases-by-item'))
            ->assertOk()
            ->assertSee('purchases-item-selector-search', false)
            ->assertSee('كل الأصناف')
            ->assertDontSee('عرض كل الأصناف');
    }

    public function test_monthly_item_reports_filter_by_item_date_and_warehouse_and_net_returns_and_discounts(): void
    {
        $otherWarehouse = Warehouse::create(['code' => '990', 'name' => 'مخزن اختبار التقرير']);
        $otherItem = Item::where('id', '!=', $this->corn->id)->firstOrFail();

        $this->inv()->create([
            'type' => 'sale',
            'date' => '2026-10-10',
            'party_id' => $this->client->id,
            'warehouse_id' => $this->raw->id,
            'discount' => 15,
            'lines' => [
                ['item_id' => $this->corn->id, 'qty' => 10, 'price' => 20, 'discount' => 5],
                ['item_id' => $otherItem->id, 'qty' => 2, 'price' => 10, 'discount' => 0],
            ],
        ]);
        $this->inv()->create([
            'type' => 'sreturn',
            'date' => '2026-10-12',
            'party_id' => $this->client->id,
            'warehouse_id' => $this->raw->id,
            'lines' => [$this->line(2, 20)],
        ]);
        $this->inv()->create([
            'type' => 'sale',
            'date' => '2026-10-10',
            'party_id' => $this->client->id,
            'warehouse_id' => $otherWarehouse->id,
            'lines' => [$this->line(1, 100)],
        ]);

        $sales = app(ReportService::class)->itemInvoicesReport(
            'sales',
            '2026-10-01',
            '2026-10-31',
            $this->corn->id,
            $this->raw->id
        );
        $this->assertSame(2, $sales['invoice_count']);
        $this->assertSame(8.0, $sales['net_quantity']);
        $this->assertSame(181.4, $sales['normal_total']);
        $this->assertSame(40.0, $sales['return_total']);
        $this->assertSame(141.4, $sales['net_total']);

        $this->purchase(5, 10, [
            'date' => '2026-10-13',
            'discount' => 5,
            'lines' => [['item_id' => $this->corn->id, 'qty' => 5, 'price' => 10, 'discount' => 5]],
        ]);
        $this->inv()->create([
            'type' => 'preturn',
            'date' => '2026-10-14',
            'party_id' => $this->supplier->id,
            'warehouse_id' => $this->raw->id,
            'lines' => [$this->line(1, 10)],
        ]);
        $this->purchase(2, 15, [
            'date' => '2026-10-15',
            'lines' => [$this->line(2, 15, $otherItem)],
        ]);

        $purchases = app(ReportService::class)->itemInvoicesReport(
            'purchases',
            '2026-10-01',
            '2026-10-31',
            null,
            $this->raw->id
        );
        $this->assertSame(3, $purchases['invoice_count']);
        $this->assertSame(60.0, $purchases['net_total']);

        $this->get(route('reports.sales-by-item', [
            'run' => 1,
            'item_id' => $this->corn->id,
            'warehouse_id' => $this->raw->id,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]))->assertOk()->assertSee('141.40')->assertSee('مردود مبيعات');

        $this->get(route('reports.purchases-by-item', [
            'run' => 1,
            'warehouse_id' => $this->raw->id,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]))->assertOk()->assertSee('كل الأصناف')->assertSee('60.00');
    }

    public function test_item_card_groups_invoice_types_in_requested_order_and_keeps_date_balances(): void
    {
        $this->purchase(1000, 10);
        $this->inv()->create([
            'type' => 'sale',
            'date' => '2026-10-04',
            'party_id' => $this->client->id,
            'warehouse_id' => $this->raw->id,
            'lines' => [$this->line(100, 12)],
        ]);
        $this->inv()->create([
            'type' => 'sreturn',
            'date' => '2026-10-02',
            'party_id' => $this->client->id,
            'warehouse_id' => $this->raw->id,
            'lines' => [$this->line(20, 12)],
        ]);
        $this->inv()->create([
            'type' => 'preturn',
            'date' => '2026-10-03',
            'party_id' => $this->supplier->id,
            'warehouse_id' => $this->raw->id,
            'lines' => [$this->line(10, 10)],
        ]);

        $card = app(ReportService::class)->itemCard($this->corn, '2026-10-01', '2026-10-31');

        $this->assertSame([
            'فواتير المشتريات',
            'فواتير المبيعات',
            'مردود مبيعات',
            'مردود مشتريات',
        ], array_column($card['rows'], 'section'));
        $this->assertSame([1000.0, 910.0, 1020.0, 1010.0], array_column($card['rows'], 'bal'));
        $this->assertSame(910.0, $card['close']);
    }

    public function test_transfer_moves_money_between_treasuries(): void
    {
        $a = $this->main;
        $b = Treasury::where('code', '3')->first();
        $ba = $a->balance();
        $bb = $b->balance();
        app(\App\Services\TransferService::class)->create(['date' => '2026-10-04', 'from_treasury_id' => $a->id, 'to_treasury_id' => $b->id, 'amount' => 5000]);
        $this->assertEquals($ba - 5000, $a->fresh()->balance());
        $this->assertEquals($bb + 5000, $b->fresh()->balance());
    }

    public function test_transfers_page_and_sidebar_link_are_removed_without_deleting_transfer_data(): void
    {
        $destination = Treasury::where('code', '3')->firstOrFail();
        $transfer = app(\App\Services\TransferService::class)->create([
            'date' => '2026-12-11',
            'from_treasury_id' => $this->main->id,
            'to_treasury_id' => $destination->id,
            'amount' => 25,
        ]);

        $this->get('/transfers')->assertStatus(405);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('>التحويلات</a>', false);
        $this->assertDatabaseHas('transfers', [
            'id' => $transfer->id,
            'status' => 'posted',
            'amount' => 25,
        ]);
    }

    public function test_pages_render(): void
    {
        $this->purchase(1000, 10);
        $s = $this->sale(10, 10);
        $this->get('/reports/item_detail')->assertNotFound();
        foreach (['/', '/parties', '/items', '/warehouses', '/treasuries', '/vouchers/receipt', '/vouchers/payment', '/users',
            '/invoices/list/sales', '/invoices/list/purchases', '/invoices/new/sale', '/invoices/new/purchase', '/invoices/new/scredit', '/invoices/'.$s->id, '/invoices/'.$s->id.'/edit', '/reports',
            '/reports/party_statement?run=1&party_id='.$this->client->id, '/reports/party_balances?run=1', '/reports/item_card?run=1&item_id='.$this->corn->id,
            '/reports/stock_balances?run=1', '/reports/book_totals?run=1&from_no=1&to_no=25&warehouse_id='.$this->raw->id,
            '/reports/sales?run=1', '/reports/treasury_statement?run=1&treasury_id='.$this->main->id, '/reports/modified_invoices?run=1'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_treasury_create_button_has_clear_styled_action(): void
    {
        $this->get(route('treasuries'))
            ->assertOk()
            ->assertSee('treasury-create-button', false)
            ->assertSee('إضافة خزينة جديدة');
    }

    public function test_treasury_statement_preview_button_has_dedicated_style(): void
    {
        $this->get(route('reports.show', [
            'key' => 'treasury_statement',
            'run' => 1,
            'treasury_id' => $this->main->id,
        ]))
            ->assertOk()
            ->assertSee('treasury-statement-preview-button', false)
            ->assertSee('معاينة');
    }

    public function test_warehouse_create_button_has_clear_styled_action(): void
    {
        $this->get(route('warehouses'))
            ->assertOk()
            ->assertSee('warehouse-create-button', false)
            ->assertSee('إضافة مخزن جديد');
    }

    public function test_sales_and_purchases_menus_link_to_returns_listings(): void
    {
        $purchaseReturn = $this->inv()->create([
            'type' => 'preturn',
            'date' => '2026-12-04',
            'party_id' => $this->supplier->id,
            'warehouse_id' => $this->raw->id,
            'lines' => [$this->line(1, 10)],
        ]);
        $salesReturn = $this->inv()->create([
            'type' => 'sreturn',
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'warehouse_id' => $this->raw->id,
            'lines' => [$this->line(1, 10)],
        ]);

        $dashboard = $this->get(route('dashboard'))->assertOk();
        $dashboardHtml = $dashboard->getContent();
        preg_match('/<details data-sidebar-dropdown="purchases".*?<\/details>/s', $dashboardHtml, $purchasesMenu);
        preg_match('/<details data-sidebar-dropdown="sales".*?<\/details>/s', $dashboardHtml, $salesMenu);
        preg_match('/<details data-sidebar-dropdown="reports".*?<\/details>/s', $dashboardHtml, $reportsMenu);

        $this->assertCount(1, $purchasesMenu);
        $this->assertCount(1, $salesMenu);
        $this->assertCount(1, $reportsMenu);
        $this->assertStringContainsString('عرض مردود مشتريات', $purchasesMenu[0]);
        $this->assertStringContainsString(route('invoices.index', 'purchases').'?type=preturn', $purchasesMenu[0]);
        $this->assertStringContainsString('عرض فواتير المشتريات غير المسعرة', $purchasesMenu[0]);
        $this->assertStringContainsString(route('invoices.index', 'purchases').'?type=purchase&amp;unpriced=1', $purchasesMenu[0]);
        $this->assertLessThan(
            strpos($purchasesMenu[0], 'عرض فواتير المشتريات غير المسعرة'),
            strpos($purchasesMenu[0], 'عرض مردود مشتريات')
        );
        $this->assertStringNotContainsString('عرض الفواتير المعدّلة', $purchasesMenu[0]);
        $this->assertStringContainsString('عرض إشعار خصم المشتريات', $purchasesMenu[0]);
        $this->assertStringContainsString(route('invoices.index', 'purchases').'?type=pdebit', $purchasesMenu[0]);
        $this->assertLessThan(
            strpos($purchasesMenu[0], 'عرض إشعار خصم المشتريات'),
            strpos($purchasesMenu[0], 'إشعار خصم على المشتريات')
        );
        $this->assertLessThan(
            strpos($purchasesMenu[0], 'عرض فواتير المشتريات'),
            strpos($purchasesMenu[0], 'إضافة فاتورة مشتريات')
        );
        $this->assertStringContainsString('عرض مردود مبيعات', $salesMenu[0]);
        $this->assertStringContainsString(route('invoices.index', 'sales').'?type=sreturn', $salesMenu[0]);
        $this->assertStringContainsString('تجميع المبيعات حسب دفتر الأذون', $salesMenu[0]);
        $this->assertStringContainsString(route('reports.show', 'book_totals'), $salesMenu[0]);
        $this->assertStringNotContainsString('تجميع المبيعات حسب دفتر الأذون', $reportsMenu[0]);
        $this->assertStringContainsString('عرض فواتير المبيعات غير المسعرة', $salesMenu[0]);
        $this->assertStringContainsString(route('invoices.index', 'sales').'?type=sale&amp;unpriced=1', $salesMenu[0]);
        $this->assertLessThan(
            strpos($salesMenu[0], 'تجميع المبيعات حسب دفتر الأذون'),
            strpos($salesMenu[0], 'عرض مردود مبيعات')
        );
        $this->assertLessThan(
            strpos($salesMenu[0], 'عرض فواتير المبيعات غير المسعرة'),
            strpos($salesMenu[0], 'تجميع المبيعات حسب دفتر الأذون')
        );
        $this->assertStringNotContainsString('عرض الفواتير المعدّلة', $salesMenu[0]);
        $this->assertStringContainsString('عرض إشعار خصم المبيعات', $salesMenu[0]);
        $this->assertStringContainsString(route('invoices.index', 'sales').'?type=scredit', $salesMenu[0]);
        $this->assertLessThan(
            strpos($salesMenu[0], 'عرض إشعار خصم المبيعات'),
            strpos($salesMenu[0], 'إشعار خصم على المبيعات')
        );
        $this->assertLessThan(
            strpos($salesMenu[0], 'عرض فواتير المبيعات'),
            strpos($salesMenu[0], 'إضافة فاتورة مبيعات')
        );

        $bookTotalsPage = $this->get(route('reports.show', 'book_totals'))->assertOk();
        $bookTotalsHtml = $bookTotalsPage->getContent();
        preg_match('/<details data-sidebar-dropdown="sales".*?<\/details>/s', $bookTotalsHtml, $activeSalesMenu);
        preg_match('/<details data-sidebar-dropdown="reports".*?<\/details>/s', $bookTotalsHtml, $inactiveReportsMenu);
        $this->assertCount(1, $activeSalesMenu);
        $this->assertCount(1, $inactiveReportsMenu);
        $this->assertStringContainsString('class="side-dropdown is-open" open', $activeSalesMenu[0]);
        $this->assertStringContainsString('class="on"', $activeSalesMenu[0]);
        $this->assertStringNotContainsString('class="side-dropdown is-open" open', $inactiveReportsMenu[0]);

        $this->get(route('invoices.index', ['side' => 'purchases', 'type' => 'preturn']))
            ->assertOk()
            ->assertSee('مردود مشتريات')
            ->assertSee((string) $purchaseReturn->no);

        $this->get(route('invoices.index', ['side' => 'purchases', 'type' => 'pdebit']))
            ->assertOk()
            ->assertSee('إشعارات الخصم على المشتريات');

        $this->get(route('invoices.index', ['side' => 'sales', 'type' => 'sreturn']))
            ->assertOk()
            ->assertSee('مردود مبيعات')
            ->assertSee((string) $salesReturn->no);

        $this->get(route('invoices.index', ['side' => 'sales', 'type' => 'scredit']))
            ->assertOk()
            ->assertSee('إشعارات الخصم على المبيعات');
    }

    public function test_invoice_and_party_lists_paginate_and_preserve_search_filters(): void
    {
        for ($number = 1; $number <= 30; $number++) {
            Invoice::create([
                'type' => 'sale',
                'no' => 10000 + $number,
                'date' => '2026-10-01',
                'party_id' => $this->client->id,
                'warehouse_id' => $this->raw->id,
                'payment_type' => 'credit',
                'status' => 'posted',
            ]);

            Party::create([
                'code' => (string) (80000 + $number),
                'name' => 'طرف ترقيم '.$number,
                'opening_balance' => 0,
            ]);
        }

        $invoiceFilters = ['side' => 'sales', 'type' => 'sale', 'q' => $this->client->code];
        $this->get(route('invoices.index', $invoiceFilters))
            ->assertOk()
            ->assertSee('10030')
            ->assertDontSee('10005')
            ->assertSee('صفحة 1 من 2');

        $this->get(route('invoices.index', $invoiceFilters + ['page' => 2]))
            ->assertOk()
            ->assertSee('10005')
            ->assertDontSee('10030')
            ->assertSee('value="'.$this->client->code.'"', false)
            ->assertSee('صفحة 2 من 2');

        $partyFilters = ['q' => 'طرف ترقيم'];
        $this->get(route('parties', $partyFilters))
            ->assertOk()
            ->assertSee('طرف ترقيم 25')
            ->assertDontSee('طرف ترقيم 26')
            ->assertSee('صفحة 1 من 2');

        $this->get(route('parties', $partyFilters + ['page' => 2]))
            ->assertOk()
            ->assertSee('طرف ترقيم 30')
            ->assertDontSee('طرف ترقيم 25')
            ->assertSee('value="طرف ترقيم"', false)
            ->assertSee('صفحة 2 من 2');
    }

    public function test_unpriced_purchase_and_sales_invoice_lists_only_show_posted_invoices_with_zero_price_lines(): void
    {
        $unpricedSale = $this->sale(2, 0);
        $pricedSale = $this->sale(2, 10);
        $outsideRangeSale = $this->sale(2, 0, ['date' => '2026-09-30']);
        $unpricedPurchase = $this->purchase(2, 0);
        $pricedPurchase = $this->purchase(2, 10);
        $outsideRangePurchase = $this->purchase(2, 0, ['date' => '2026-09-30']);

        $dateRange = ['from' => '2026-10-01', 'to' => '2026-10-31'];
        $this->get(route('invoices.index', ['side' => 'sales', 'type' => 'sale', 'unpriced' => 1] + $dateRange))
            ->assertOk()
            ->assertSee('فواتير المبيعات غير المسعرة')
            ->assertSee('<td>'.$unpricedSale->no.'</td>', false)
            ->assertDontSee('<td>'.$pricedSale->no.'</td>', false)
            ->assertDontSee('<td>'.$outsideRangeSale->no.'</td>', false);

        $this->get(route('invoices.index', ['side' => 'purchases', 'type' => 'purchase', 'unpriced' => 1] + $dateRange))
            ->assertOk()
            ->assertSee('فواتير المشتريات غير المسعرة')
            ->assertSee('<td>'.$unpricedPurchase->no.'</td>', false)
            ->assertDontSee('<td>'.$pricedPurchase->no.'</td>', false)
            ->assertDontSee('<td>'.$outsideRangePurchase->no.'</td>', false);
    }

    public function test_unpriced_invoice_list_defaults_to_current_month_and_shows_date_filters(): void
    {
        $currentMonthInvoice = $this->sale(2, 0, ['date' => now()->startOfMonth()->toDateString()]);
        $previousMonthInvoice = $this->sale(2, 0, ['date' => now()->subMonth()->toDateString()]);

        $this->get(route('invoices.index', ['side' => 'sales', 'type' => 'sale', 'unpriced' => 1]))
            ->assertOk()
            ->assertSee('name="from"', false)
            ->assertSee('name="to"', false)
            ->assertSee('value="'.now()->startOfMonth()->format('d/m/Y').'"', false)
            ->assertSee('<td>'.$currentMonthInvoice->no.'</td>', false)
            ->assertDontSee('<td>'.$previousMonthInvoice->no.'</td>', false);
    }

    public function test_receipt_and_payment_forms_have_searchable_party_selection(): void
    {
        foreach ([
            '/vouchers/receipt' => 'قبض من عميل أو مورد',
            '/vouchers/payment' => 'صرف لمورد أو عميل',
        ] as $url => $partyLabel) {
            $this->get($url)
                ->assertOk()
                ->assertSee('role="combobox"', false)
                ->assertSee('name="party_id"', false)
                ->assertSee('ابحث باسم العميل أو المورد أو الكود')
                ->assertSee($partyLabel);
        }
    }

    public function test_receipt_and_payment_expense_forms_use_configured_category_dropdowns(): void
    {
        $this->get('/vouchers/receipt?mode=expense')
            ->assertOk()
            ->assertSee('تصنيف الإيراد')
            ->assertSee('إيرادات أخرى')
            ->assertSee('حفظ المستند');

        $this->get('/vouchers/payment?mode=expense')
            ->assertOk()
            ->assertSee('بند المصروف')
            ->assertSee('مرتبات الموظفين')
            ->assertSee('صدقات')
            ->assertSee('إكراميات')
            ->assertSee('مصروفات السيارات')
            ->assertSee('مصروفات المكتب')
            ->assertSee('مصروفات البوفيه')
            ->assertSee('مصروفات وعمولات بنكية')
            ->assertDontSee('نقل وشحن')
            ->assertDontSee('كهرباء ومياه')
            ->assertDontSee('صيانة وإصلاحات')
            ->assertDontSee('مصروفات إدارية')
            ->assertDontSee('أخرى')
            ->assertSee('حفظ المستند');
    }

    public function test_voucher_kind_buttons_and_save_button_use_livewire(): void
    {
        $this->get('/vouchers/receipt?mode=party')
            ->assertOk()
            ->assertSeeLivewire(VoucherEntry::class)
            ->assertSee('قبض من عميل أو مورد')
            ->assertSee('حفظ المستند');

        $this->get('/vouchers/receipt?mode=expense')
            ->assertOk()
            ->assertSeeLivewire(VoucherEntry::class)
            ->assertSee('تصنيف الإيراد');
    }

    public function test_receipt_page_has_no_duplicate_voucher_list(): void
    {
        $this->get('/vouchers/receipt?mode=party')
            ->assertOk()
            ->assertSee('السندات المسجَّلة في هذه الجلسة')
            ->assertDontSee('voucher-list-toolbar', false)
            ->assertSee('aria-autocomplete="list"', false)
            ->assertSee('wire:model="treasuryId"', false)
            ->assertSee('<option value="">اختر الخزينة</option>', false)
            ->assertDontSee('treasury-dropdown-trigger', false)
            ->assertDontSee('اكتب اسم الخزينة أو الكود');
    }

    public function test_receipt_livewire_entry_saves_and_opens_session_preview(): void
    {
        $otherTreasury = Treasury::where('code', '2')->firstOrFail();

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->assertSet('treasuryId', (string) $this->main->id)
            ->set('partySearch', $this->client->name)
            ->call('selectParty', $this->client->id)
            ->set('treasuryId', (string) $otherTreasury->id)
            ->set('date', '2026-12-04')
            ->set('amount', '250')
            ->set('payMethod', 'cash')
            ->set('description', 'قبض تجريبي')
            ->call('store')
            ->assertHasNoErrors()
            ->assertSet('treasuryId', (string) $this->main->id)
            ->assertDispatched('focus-voucher-party');

        $voucher = Voucher::where('description', 'قبض تجريبي')->firstOrFail();
        $this->assertSame('2026-12-04', $voucher->date->toDateString());
        $this->assertSame($otherTreasury->id, $voucher->treasury_id);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->assertSee('window.getSelection()?.toString()', false)
            ->assertSee('$wire.openVoucher(', false)
            ->assertDontSee('wire:click="openVoucher(', false)
            ->call('openVoucher', $voucher->id)
            ->assertSet('currentVoucher.id', $voucher->id)
            ->assertSee($voucher->title())
            ->call('closeVoucher')
            ->assertSet('currentVoucher', null)
            ->call('editVoucher', $voucher->id)
            ->assertSet('date', '2026-12-04');
    }

    public function test_session_voucher_preview_has_edit_button_and_loads_edit_form(): void
    {
        $this->get(route('vouchers.index', ['type' => 'receipt']))
            ->assertOk()
            ->assertSee('<h2>إضافة سند قبض لعميل أو مورد</h2>', false);

        $voucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 250,
            'pay_method' => 'cash',
            'description' => 'سند قابل للتعديل',
        ]);
        session(['sess.voucher.receipt' => [$voucher->id]]);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->call('openVoucher', $voucher->id)
            ->assertSee('تعديل')
            ->call('editVoucher', $voucher->id)
            ->assertSet('currentVoucher', null)
            ->assertSet('editingVoucherId', $voucher->id)
            ->assertSet('amount', '250.00')
            ->assertSee('حفظ التعديلات');

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party', 'showAll' => true])
            ->call('openVoucher', $voucher->id)
            ->assertSee('تعديل السند')
            ->call('editVoucher', $voucher->id)
            ->assertRedirect(route('vouchers.index', [
                'type' => 'receipt',
                'mode' => 'party',
                'edit' => $voucher->id,
            ]));

        Livewire::test(VoucherEntry::class, [
            'type' => 'receipt',
            'mode' => 'party',
            'editId' => $voucher->id,
        ])
            ->assertSet('editingVoucherId', $voucher->id)
            ->assertSet('amount', '250.00')
            ->assertSee('حفظ التعديلات');

        $this->get(route('vouchers.index', [
            'type' => 'receipt',
            'mode' => 'party',
            'edit' => $voucher->id,
        ]))
            ->assertOk()
            ->assertSeeLivewire(VoucherEntry::class)
            ->assertSee('حفظ التعديلات')
            ->assertSee('<h2>تعديل سند قبض لعميل أو مورد</h2>', false);
    }

    public function test_saving_voucher_edits_keeps_the_edit_form_open_and_confirms_the_update(): void
    {
        $voucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 250,
            'pay_method' => 'cash',
            'description' => 'سند للتعديل',
        ]);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->call('editVoucher', $voucher->id)
            ->set('amount', '300')
            ->call('store')
            ->assertHasNoErrors()
            ->assertSet('editingVoucherId', $voucher->id)
            ->assertSet('amount', '300')
            ->assertSee('حفظ التعديلات')
            ->assertDispatched('toast', message: 'تم تعديل السند.', type: 'success')
            ->assertNotDispatched('focus-voucher-party');

        $this->assertSame(300.0, (float) $voucher->fresh()->amount);
        $this->get(route('vouchers.index', ['type' => 'receipt']))
            ->assertOk()
            ->assertSee('id="app-notification"', false)
            ->assertSee("window.addEventListener('toast'", false);
    }

    public function test_session_success_uses_the_central_notification_without_a_duplicate_flash(): void
    {
        $this->withSession(['ok' => 'تمت العملية بنجاح.'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-notification-type="success"', false)
            ->assertSee('تمت العملية بنجاح.')
            ->assertDontSee('<div class="flash">تمت العملية بنجاح.</div>', false);
    }

    public function test_invoice_save_message_uses_the_central_notification(): void
    {
        $this->get(route('invoices.create', 'purchase'))
            ->assertOk()
            ->assertSee("window.showAppNotification(this.saveMessage, 'success')", false)
            ->assertDontSee('x-show="saveMessage"', false);
    }

    public function test_livewire_voucher_validation_toast_has_an_explicit_error_type(): void
    {
        $voucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 250,
            'pay_method' => 'cash',
        ]);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->call('setChequeStatus', $voucher->id, 'invalid')
            ->assertDispatched('toast', message: 'لا يمكن تغيير حالة هذا المستند.', type: 'error');
    }

    public function test_voucher_form_heading_matches_receipt_and_payment_kinds(): void
    {
        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->assertSee('<h2>إضافة سند قبض لعميل أو مورد</h2>', false)
            ->call('setKind', 'expense')
            ->assertSee('<h2>إضافة سند قبض مصروف</h2>', false);

        Livewire::test(VoucherEntry::class, ['type' => 'payment', 'mode' => 'party'])
            ->assertSee('<h2>إضافة سند صرف لعميل أو مورد</h2>', false)
            ->call('setKind', 'expense')
            ->assertSee('<h2>إضافة سند صرف مصروف</h2>', false);
    }

    public function test_editing_voucher_prompts_before_changing_party(): void
    {
        $voucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 250,
            'pay_method' => 'cash',
            'description' => 'سند تغيير الطرف',
        ]);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->call('editVoucher', $voucher->id)
            ->assertSet('previousPartyId', (string) $this->client->id)
            ->call('setKind', 'expense')
            ->assertSet('previousPartyId', (string) $this->client->id)
            ->call('setKind', 'party')
            ->assertSet('partyId', (string) $this->client->id)
            ->set('partySearch', $this->supplier->name)
            ->assertSet('previousPartyId', (string) $this->client->id)
            ->assertSet('partyId', '')
            ->call('selectParty', $this->supplier->id)
            ->assertSet('showPartyChangeConfirmation', true)
            ->assertSet('partyId', (string) $this->client->id)
            ->assertSee('هل تريد تغيير الطرف المرتبط بهذا السند؟')
            ->call('cancelPartyChange')
            ->assertSet('showPartyChangeConfirmation', false)
            ->assertSet('partyId', (string) $this->client->id)
            ->assertSet('partySearch', $this->client->label())
            ->set('partySearch', $this->supplier->name)
            ->call('selectParty', $this->supplier->id)
            ->call('confirmPartyChange')
            ->assertSet('showPartyChangeConfirmation', false)
            ->assertSet('partyId', (string) $this->supplier->id);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->set('partySearch', $this->supplier->name)
            ->call('selectParty', $this->supplier->id)
            ->assertSet('showPartyChangeConfirmation', false)
            ->assertSet('partyId', (string) $this->supplier->id)
            ->assertDontSee('هل تريد تغيير الطرف المرتبط بهذا السند؟');
    }

    public function test_invoice_edit_form_has_party_change_confirmation(): void
    {
        $invoice = $this->sale(2, 10);

        $this->get(route('invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('هل تريد تغيير الطرف المرتبط بهذه الفاتورة؟', false)
            ->assertSee('confirmedPartyId: Number(c.partyId || 0)', false);
    }

    public function test_voucher_preview_shows_creator_and_latest_editor(): void
    {
        $creator = User::firstOrFail();
        $voucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 250,
            'pay_method' => 'cash',
        ]);
        session(['sess.voucher.receipt' => [$voucher->id]]);
        $createdAt = $voucher->created_at->format('d/m/Y H:i');

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->call('openVoucher', $voucher->id)
            ->assertSee('بيانات الإضافة والتعديل')
            ->assertSee('أضيف بواسطة')
            ->assertSee($creator->name)
            ->assertSee('تاريخ الإضافة: '.$createdAt)
            ->assertSee('لم يتم تعديل السند');
        Livewire::test(DocumentViewer::class)
            ->call('openDocument', 'voucher', $voucher->id)
            ->assertSee('أضافها')
            ->assertSee($creator->name)
            ->assertSee('تاريخ الإضافة: '.$createdAt)
            ->assertSee('تعديل السند')
            ->assertSee(route('vouchers.index', ['type' => 'receipt', 'mode' => 'party', 'edit' => $voucher->id]).'#voucher-form');

        $editor = User::create([
            'name' => 'مستخدم عدّل السند',
            'email' => 'voucher-editor@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);
        $this->actingAs($editor);
        app(VoucherService::class)->update($voucher, [
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 300,
            'pay_method' => 'cash',
        ]);
        $editedAt = ActivityLog::where('loggable_type', $voucher->getMorphClass())
            ->where('loggable_id', $voucher->id)
            ->where('action', 'تعديل')
            ->latest('id')
            ->firstOrFail()
            ->created_at
            ->format('d/m/Y H:i');

        $this->actingAs($creator);
        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->call('openVoucher', $voucher->id)
            ->assertSee('أضيف بواسطة')
            ->assertSee($creator->name)
            ->assertSee('آخر تعديل بواسطة')
            ->assertSee($editor->name)
            ->assertSee('تاريخ آخر تعديل: '.$editedAt)
            ->assertDontSee('لم يتم تعديل السند');
        Livewire::test(DocumentViewer::class)
            ->call('openDocument', 'voucher', $voucher->id)
            ->assertSee('أضافها')
            ->assertSee($creator->name)
            ->assertSee('عدلها')
            ->assertSee($editor->name)
            ->assertSee('تاريخ آخر تعديل: '.$editedAt);
    }

    public function test_session_voucher_preview_supports_arrow_key_navigation(): void
    {
        $first = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 100,
            'pay_method' => 'cash',
        ]);
        $second = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-12-04',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 200,
            'pay_method' => 'cash',
        ]);
        session(['sess.voucher.receipt' => [$first->id, $second->id]]);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->call('openVoucher', $first->id)
            ->assertSee('wire:keydown.up.window.prevent="previousVoucher"', false)
            ->assertSee('wire:keydown.down.window.prevent="nextVoucher"', false)
            ->call('nextVoucher')
            ->assertSet('currentVoucher.id', $second->id)
            ->call('previousVoucher')
            ->assertSet('currentVoucher.id', $first->id);
    }

    public function test_viewer_arrow_navigation_follows_descending_invoice_and_voucher_lists(): void
    {
        $olderInvoice = $this->sale(10, 10, ['date' => '2026-10-01']);
        $newerInvoice = $this->sale(20, 12, ['date' => '2026-10-05']);

        Livewire::test(DocumentViewer::class)
            ->call('openDocument', 'invoice', $olderInvoice->id)
            ->call('nextDocument')
            ->assertSet('document.id', $newerInvoice->id)
            ->call('previousDocument')
            ->assertSet('document.id', $olderInvoice->id)
            ->assertSee('$wire.nextDocument()', false)
            ->assertSee('$wire.previousDocument()', false);

        $olderVoucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-10-01',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 100,
            'pay_method' => 'cash',
        ]);
        $newerVoucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-10-05',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 200,
            'pay_method' => 'cash',
        ]);

        Livewire::test(DocumentViewer::class)
            ->call('openDocument', 'voucher', $olderVoucher->id)
            ->call('nextDocument')
            ->assertSet('document.id', $newerVoucher->id)
            ->call('previousDocument')
            ->assertSet('document.id', $olderVoucher->id);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party', 'showAll' => true])
            ->call('openVoucher', $newerVoucher->id)
            ->call('nextVoucher')
            ->assertSet('currentVoucher.id', $olderVoucher->id)
            ->call('previousVoucher')
            ->assertSet('currentVoucher.id', $newerVoucher->id);
    }

    public function test_payment_expense_voucher_does_not_require_description(): void
    {
        $voucher = app(VoucherService::class)->create([
            'type' => 'payment',
            'date' => '2026-12-04',
            'category' => Voucher::PAYMENT_CATEGORIES[0],
            'treasury_id' => $this->main->id,
            'amount' => 10,
            'pay_method' => 'cash',
            'description' => '',
        ]);

        $this->assertSame('', $voucher->description);
    }

    public function test_sidebar_voucher_listing_loads_twenty_five_then_more_on_demand(): void
    {
        foreach (range(1, 22) as $number) {
            Voucher::create([
                'type' => 'receipt',
                'no' => 700 + $number,
                'date' => '2026-12-04',
                'category' => 'تصنيف اختبار '.$number,
                'treasury_id' => $this->main->id,
                'amount' => 10,
                'pay_method' => 'cash',
                'status' => 'posted',
            ]);
        }

        $this->get('/vouchers/receipt?mode=expense&view=1')
            ->assertOk()
            ->assertSeeLivewire(VoucherEntry::class)
            ->assertSee('عرض سندات القبض');

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'expense', 'showAll' => true])
            ->assertDontSee('ابحث برقم السند أو الطرف أو الخزينة أو البيان')
            ->assertSee('عرض 22 من 22 سند')
            ->assertSee('تصنيف اختبار 22')
            ->assertDontSee('تصنيف اختبار 1</td>')
            ->call('loadMore')
            ->assertSee('عرض 22 من 22 سند')
            ->assertSee('تصنيف اختبار 1');
    }

    public function test_treasury_selector_is_a_dropdown_without_search(): void
    {
        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->assertSee('wire:model="treasuryId"', false)
            ->assertSee('<option value="">اختر الخزينة</option>', false)
            ->assertSee($this->main->name)
            ->assertDontSee('treasurySearch')
            ->assertDontSee('اكتب اسم الخزينة أو الكود')
            ->call('selectTreasury', $this->main->id)
            ->assertSet('treasuryId', (string) $this->main->id)
            ->assertSee($this->main->name);
    }

    public function test_sticky_treasury_is_shared_across_voucher_types_and_scoped_per_user(): void
    {
        $stickyTreasury = Treasury::where('code', '2')->firstOrFail();

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->set('treasuryId', (string) $stickyTreasury->id)
            ->call('pinTreasury')
            ->assertHasNoErrors()
            ->assertSet('treasuryId', (string) $stickyTreasury->id)
            ->assertSee('voucher-sticky-treasury-status', false)
            ->assertSee('<select wire:model="treasuryId" required disabled>', false)
            ->assertSee('wire:click="beginStickyTreasuryChange"', false)
            ->assertSee('wire:click="unpinTreasury"', false)
            ->assertSee($stickyTreasury->name);

        Livewire::test(VoucherEntry::class, ['type' => 'payment', 'mode' => 'party'])
            ->assertSet('treasuryId', (string) $stickyTreasury->id)
            ->assertSee($stickyTreasury->name);

        $otherUser = User::create([
            'name' => 'محاسب آخر',
            'email' => 'other-accountant@example.test',
            'password' => 'password123',
            'role' => 'accountant',
        ]);

        Livewire::actingAs($otherUser)
            ->test(VoucherEntry::class, ['type' => 'payment', 'mode' => 'party'])
            ->assertSet('treasuryId', (string) $this->main->id)
            ->assertDontSee('voucher-sticky-treasury-status', false);
    }

    public function test_sticky_treasury_change_is_confirmed_and_controls_new_voucher_posting(): void
    {
        $firstStickyTreasury = Treasury::where('code', '2')->firstOrFail();
        $replacementTreasury = Treasury::where('code', '3')->firstOrFail();

        $component = Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->set('treasuryId', (string) $firstStickyTreasury->id)
            ->call('pinTreasury')
            ->call('beginStickyTreasuryChange')
            ->assertSet('isChangingStickyTreasury', true)
            ->assertSet('treasuryId', '')
            ->assertSee('wire:click="cancelStickyTreasuryChange"', false)
            ->call('store')
            ->assertHasErrors('treasury_id')
            ->call('cancelStickyTreasuryChange')
            ->assertSet('isChangingStickyTreasury', false)
            ->assertSet('treasuryId', (string) $firstStickyTreasury->id)
            ->call('beginStickyTreasuryChange')
            ->set('treasuryId', (string) $replacementTreasury->id)
            ->call('pinTreasury')
            ->assertHasNoErrors()
            ->assertSet('isChangingStickyTreasury', false)
            ->set('treasuryId', (string) $this->main->id)
            ->assertSet('treasuryId', (string) $replacementTreasury->id)
            ->set('partySearch', $this->client->name)
            ->call('selectParty', $this->client->id)
            ->set('date', '2026-12-10')
            ->set('amount', '250')
            ->set('description', 'سند بالخزينة المثبتة')
            ->call('store')
            ->assertHasNoErrors()
            ->assertSet('treasuryId', (string) $replacementTreasury->id);

        $voucher = Voucher::where('description', 'سند بالخزينة المثبتة')->firstOrFail();
        $this->assertSame($replacementTreasury->id, $voucher->treasury_id);

        Livewire::test(VoucherEntry::class, ['type' => 'payment', 'mode' => 'party'])
            ->assertSet('treasuryId', (string) $replacementTreasury->id)
            ->call('unpinTreasury')
            ->assertDontSee('voucher-sticky-treasury-status', false);

        Livewire::test(VoucherEntry::class, ['type' => 'payment', 'mode' => 'party'])
            ->assertSet('treasuryId', (string) $this->main->id)
            ->assertDontSee('voucher-sticky-treasury-status', false);
    }

    public function test_sticky_treasury_does_not_change_treasury_on_existing_vouchers(): void
    {
        $voucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-12-01',
            'party_id' => $this->client->id,
            'treasury_id' => $this->main->id,
            'amount' => 100,
            'description' => 'سند قديم',
        ]);
        $stickyTreasury = Treasury::where('code', '2')->firstOrFail();

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->set('treasuryId', (string) $stickyTreasury->id)
            ->call('pinTreasury')
            ->call('editVoucher', $voucher->id)
            ->assertSet('treasuryId', (string) $this->main->id)
            ->set('amount', '125')
            ->call('store')
            ->assertHasNoErrors();

        $this->assertSame($this->main->id, $voucher->fresh()->treasury_id);
        $this->assertSame('125.00', $voucher->fresh()->amount);
    }

    public function test_inactive_treasury_cannot_be_pinned(): void
    {
        $inactiveTreasury = Treasury::where('code', '2')->firstOrFail();
        $inactiveTreasury->update(['active' => false]);

        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->set('treasuryId', (string) $inactiveTreasury->id)
            ->call('pinTreasury')
            ->assertHasErrors('treasury_id')
            ->assertDontSee('voucher-sticky-treasury-status', false);
    }

    public function test_voucher_party_enter_selects_first_match(): void
    {
        Livewire::test(VoucherEntry::class, ['type' => 'receipt', 'mode' => 'party'])
            ->assertSee('wire:keydown.enter.prevent="selectFirstParty"', false)
            ->set('partySearch', $this->client->name)
            ->call('selectFirstParty')
            ->assertSet('partyId', (string) $this->client->id)
            ->assertSet('partyResultsOpen', false);
    }

    public function test_invoice_list_invoice_and_party_statement_download_as_pdf(): void
    {
        $invoice = $this->purchase(10, 10);

        $invoicePdf = $this->get(route('invoices.pdf', $invoice));
        $invoicePdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $invoicePdf->getContent());

        $listPdf = $this->get(route('invoices.export-list', ['side' => 'purchases', 'type' => 'purchase']));
        $listPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $listPdf->getContent());

        $statementPdf = $this->get(route('reports.party-statement.pdf', [
            'party_id' => $this->supplier->id,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]));
        $statementPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $statementPdf->getContent());

        $itemCardPdf = $this->get(route('reports.item-card.pdf', [
            'item_id' => $this->corn->id,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]));
        $itemCardPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $itemCardPdf->getContent());
    }

    public function test_invoice_livewire_viewer_navigates_session_invoices(): void
    {
        $first = $this->sale(10, 10);
        $second = $this->sale(20, 12);
        $this->withSession(['sess.sale' => [$first->id, $second->id]]);

        Livewire::test(InvoiceEntry::class, ['type' => 'sale'])
            ->call('viewInvoice', $first->id)
            ->assertSet('currentInvoice.id', $first->id)
            ->call('nextInvoice')
            ->assertSet('currentInvoice.id', $second->id)
            ->call('previousInvoice')
            ->assertSet('currentInvoice.id', $first->id)
            ->call('closeInvoice')
            ->assertSet('currentInvoice', null);

        Livewire::test(DocumentViewer::class)
            ->call('openDocument', 'invoice', $first->id, [$first->id, $second->id])
            ->assertSet('document.id', $first->id)
            ->assertSee($first->title())
            ->assertSee('أضافها')
            ->assertSee('تعديل الفاتورة')
            ->call('nextDocument')
            ->assertSet('document.id', $second->id)
            ->call('previousDocument')
            ->assertSet('document.id', $first->id);
    }

    public function test_purchase_and_sales_invoice_forms_use_distinct_theme_classes(): void
    {
        $this->get('/invoices/new/sale')
            ->assertOk()
            ->assertSee('invoice-page-heading--sales', false)
            ->assertSee('invoice-form--sales', false)
            ->assertSee('invoice-save-button--sales', false);

        $this->get('/invoices/new/purchase')
            ->assertOk()
            ->assertSee('invoice-page-heading--purchases', false)
            ->assertSee('invoice-form--purchases', false)
            ->assertSee('invoice-save-button--purchases', false);
    }

    public function test_invoice_list_viewer_displays_creator_and_latest_editor(): void
    {
        $creator = User::firstOrFail();
        $invoice = $this->purchase(2, 10);
        $createdAt = $invoice->created_at->format('d/m/Y H:i');

        Livewire::test(DocumentViewer::class)
            ->call('openDocument', 'invoice', $invoice->id)
            ->assertSet('document.side', 'purchases')
            ->assertSet('document.creator', $creator->name)
            ->assertSet('document.createdAt', $createdAt)
            ->assertSee('invoice-viewer--purchases', false)
            ->assertSee('أضافها')
            ->assertSee('تاريخ الإضافة: '.$createdAt)
            ->assertDontSee('عدلها');

        $editor = User::create([
            'name' => 'مستخدم عدّل الفاتورة في النافذة',
            'email' => 'invoice-modal-editor@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);
        $this->actingAs($editor);
        $this->inv()->update($invoice, [
            'date' => $invoice->date->toDateString(),
            'party_id' => $this->supplier->id,
            'warehouse_id' => $this->raw->id,
            'payment_type' => 'credit',
            'lines' => [$this->line(2, 10)],
        ]);
        $editedAt = ActivityLog::where('loggable_type', $invoice->getMorphClass())
            ->where('loggable_id', $invoice->id)
            ->where('action', 'تعديل')
            ->latest('id')
            ->firstOrFail()
            ->created_at
            ->format('d/m/Y H:i');

        $this->actingAs($creator);
        Livewire::test(DocumentViewer::class)
            ->call('openDocument', 'invoice', $invoice->id)
            ->assertSet('document.editor', $editor->name)
            ->assertSet('document.editedAt', $editedAt)
            ->assertSee('أضافها')
            ->assertSee('عدلها')
            ->assertSee($editor->name)
            ->assertSee('تاريخ آخر تعديل: '.$editedAt)
            ->assertSee('تاريخ الإضافة: '.$createdAt);
    }

    public function test_invoice_session_list_can_be_cleared(): void
    {
        $invoice = $this->sale(10, 10);
        $this->withSession(['sess.sale' => [$invoice->id]]);

        $this->get('/invoices/new/sale')
            ->assertOk()
            ->assertSee('مسح القائمة');

        Livewire::test(InvoiceEntry::class, ['type' => 'sale'])
            ->call('clearRecent');

        $this->assertSame([], session('sess.sale', []));
    }

    public function test_invoice_list_is_ordered_by_descending_invoice_number(): void
    {
        $first = $this->sale(10, 10, ['date' => '2026-10-05']);
        $second = $this->sale(20, 12, ['date' => '2026-10-01']);

        $this->get('/invoices/list/sales?type=sale')
            ->assertOk()
            ->assertSeeInOrder(['<td>'.$second->no.'</td>', '<td>'.$first->no.'</td>'], false);
    }

    public function test_receipt_and_payment_vouchers_are_ordered_by_number_in_session(): void
    {
        $firstReceipt = app(VoucherService::class)->create([
            'type' => 'receipt', 'date' => '2026-10-03', 'party_id' => $this->client->id,
            'treasury_id' => $this->main->id, 'amount' => 100, 'pay_method' => 'cash',
        ]);
        $secondReceipt = app(VoucherService::class)->create([
            'type' => 'receipt', 'date' => '2026-10-03', 'party_id' => $this->client->id,
            'treasury_id' => $this->main->id, 'amount' => 200, 'pay_method' => 'cash',
        ]);
        $firstPayment = app(VoucherService::class)->create([
            'type' => 'payment', 'date' => '2026-10-03', 'party_id' => $this->supplier->id,
            'treasury_id' => $this->main->id, 'amount' => 100, 'pay_method' => 'cash',
        ]);
        $secondPayment = app(VoucherService::class)->create([
            'type' => 'payment', 'date' => '2026-10-03', 'party_id' => $this->supplier->id,
            'treasury_id' => $this->main->id, 'amount' => 200, 'pay_method' => 'cash',
        ]);

        $this->withSession([
            'sess.voucher.receipt' => [$secondReceipt->id, $firstReceipt->id],
            'sess.voucher.payment' => [$secondPayment->id, $firstPayment->id],
        ])->get('/vouchers/receipt')
            ->assertOk()
            ->assertSeeInOrder([(string) $firstReceipt->no, (string) $secondReceipt->no]);

        $this->get('/vouchers/payment')
            ->assertOk()
            ->assertSeeInOrder([(string) $firstPayment->no, (string) $secondPayment->no]);
    }

    public function test_invoice_can_be_created_through_livewire_and_added_to_session(): void
    {
        Livewire::test(InvoiceEntry::class, ['type' => 'sale'])
            ->call('store', [
                'type' => 'sale',
                'date' => '2026-10-02',
                'party_id' => $this->client->id,
                'warehouse_id' => $this->raw->id,
                'lines' => [$this->line(5, 10)],
            ]);

        $this->assertDatabaseCount('invoices', 1);
        $this->assertCount(1, session('sess.sale'));
    }

    public function test_invoice_session_list_and_clear_button_are_reactive(): void
    {
        $invoice = $this->sale(10, 10);
        $this->withSession(['sess.sale' => [$invoice->id]])
            ->get('/invoices/new/sale')
            ->assertOk()
            ->assertSee('x-show="recent.length > 0"', false)
            ->assertSee('مسح القائمة');

        Livewire::test(InvoiceEntry::class, ['type' => 'sale'])
            ->call('clearRecent');

        $this->assertNull(session('sess.sale'));
    }

    public function test_invoice_http_flow_and_check_endpoint(): void
    {
        $this->post('/invoices/check', ['type' => 'sale', 'date' => '2026-10-02', 'party_id' => $this->client->id, 'warehouse_id' => $this->raw->id, 'lines' => [$this->line(5, 0)]])
            ->assertOk()->assertJsonStructure(['warnings']);
        $this->post('/invoices', ['type' => 'purchase', 'date' => '2026-10-02', 'party_id' => $this->supplier->id, 'warehouse_id' => $this->raw->id, 'lines' => [$this->line(10, 5)]])
            ->assertRedirect();
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_invoice_form_defaults_to_raw_warehouse_and_offers_quick_party_creation(): void
    {
        $this->get('/invoices/new/sale')
            ->assertOk()
            ->assertSee('إضافة عميل جديد')
            ->assertDontSee('name="ref_no"', false)
            ->assertSee('@keydown.enter.prevent="selectPartyOnEnter()"', false)
            ->assertSee('class="app-select invoice-treasury-select"', false)
            ->assertSee('role="listbox"', false)
            ->assertSee('class="app-select-option"', false)
            ->assertSee('@click="selectTreasury(t.id); open=false"', false)
            ->assertSee('value="'.$this->raw->id.'" selected', false);
    }

    public function test_quick_party_creation_returns_party_for_immediate_invoice_selection(): void
    {
        $response = $this->postJson('/parties/quick', ['name' => 'عميل جديد', 'phone' => '01012345678']);

        $response->assertCreated()
            ->assertJsonPath('party.name', 'عميل جديد')
            ->assertJsonPath('party.label', 'عميل جديد (8)');
        $this->assertDatabaseHas('parties', ['name' => 'عميل جديد', 'phone' => '01012345678', 'opening_balance' => 0]);
    }

    public function test_party_account_search_suggests_similar_names_and_uses_selected_party(): void
    {
        $first = Party::create(['code' => '80', 'name' => 'عميل متشابه أول']);
        $selected = Party::create(['code' => '81', 'name' => 'عميل متشابه ثان']);

        $this->getJson('/search-party/suggestions?q=عميل%20متشابه')
            ->assertOk()
            ->assertJsonFragment(['id' => $first->id, 'name' => $first->name])
            ->assertJsonFragment(['id' => $selected->id, 'name' => $selected->name]);

        $this->getJson('/search-party/suggestions?q=81')
            ->assertOk()
            ->assertJsonFragment(['id' => $selected->id, 'code' => '81', 'name' => $selected->name]);

        $this->get('/search-party?q=81')
            ->assertRedirectContains('party_id='.$selected->id);

        $this->get('/search-party?q=عميل%20متشابه&party_id='.$selected->id)
            ->assertRedirectContains('party_id='.$selected->id);
    }
}
