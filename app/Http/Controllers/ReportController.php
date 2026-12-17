<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Party;
use App\Models\Treasury;
use App\Models\Warehouse;
use App\Services\PdfExport;
use App\Services\PartyLedger;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public const GROUPS = [
        'الحسابات' => ['party_statement' => 'كشف حساب عميل / مورد', 'party_balances' => 'أرصدة العملاء والموردين'],
        'المخازن والأصناف' => ['item_card' => 'حركة صنف', 'item_detail' => 'تفصيل حركة الصنف', 'stock_balances' => 'جرد المخازن'],
        'المبيعات والمشتريات' => ['sales' => 'تقرير المبيعات', 'purchases' => 'تقرير المشتريات'],
        'الخزائن' => ['treasury_statement' => 'كشف حركة خزينة'],
        'الرقابة' => ['modified_invoices' => 'الفواتير المعدّلة'],
    ];

    public function index()
    {
        return view('reports.index', ['groups' => self::GROUPS]);
    }

    public function salesByItem(Request $request, ReportService $reports)
    {
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $selectedItem = null;
        $warehouseId = null;
        $data = null;
        $run = $request->boolean('run');
        $items = Item::orderByRaw('CAST(code AS UNSIGNED)')->get(['id', 'code', 'name']);
        $warehouses = Warehouse::where('active', true)->orderBy('id')->get(['id', 'code', 'name']);

        if ($run) {
            $filters = $request->validate([
                'item_id' => 'required|integer|exists:items,id',
                'from' => 'required|date_format:Y-m-d',
                'to' => 'required|date_format:Y-m-d|after_or_equal:from',
                'warehouse_id' => ['nullable', 'integer', Rule::exists('warehouses', 'id')->where('active', true)],
            ]);
            $from = $filters['from'];
            $to = $filters['to'];
            $selectedItem = Item::findOrFail($filters['item_id']);
            $warehouseId = isset($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null;
            $data = $reports->itemInvoicesReport('sales', $from, $to, (int) $selectedItem->id, $warehouseId);
        }

        return view('reports.item-sales', compact('from', 'to', 'items', 'warehouses', 'selectedItem', 'warehouseId', 'data', 'run'));
    }

    public function purchasesByItem(Request $request, ReportService $reports)
    {
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $selectedItem = null;
        $warehouseId = null;
        $data = null;
        $run = $request->boolean('run');
        $items = Item::orderByRaw('CAST(code AS UNSIGNED)')->get(['id', 'code', 'name']);
        $warehouses = Warehouse::where('active', true)->orderBy('id')->get(['id', 'code', 'name']);

        if ($run) {
            $filters = $request->validate([
                'item_id' => 'nullable|integer|exists:items,id',
                'from' => 'required|date_format:Y-m-d',
                'to' => 'required|date_format:Y-m-d|after_or_equal:from',
                'warehouse_id' => ['nullable', 'integer', Rule::exists('warehouses', 'id')->where('active', true)],
            ]);
            $from = $filters['from'];
            $to = $filters['to'];
            $selectedItem = isset($filters['item_id']) ? Item::findOrFail($filters['item_id']) : null;
            $warehouseId = isset($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null;
            $data = $reports->itemInvoicesReport('purchases', $from, $to, $selectedItem?->id, $warehouseId);
        }

        return view('reports.item-purchases', compact('from', 'to', 'items', 'warehouses', 'selectedItem', 'warehouseId', 'data', 'run'));
    }

    public function salesByCustomer(Request $request, ReportService $reports)
    {
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $selectedParty = null;
        $selectedItem = null;
        $data = null;
        $run = $request->boolean('run');
        $parties = Party::where('active', true)->orderByRaw('CAST(code AS UNSIGNED)')->get(['id', 'code', 'name']);
        $items = Item::orderByRaw('CAST(code AS UNSIGNED)')->get(['id', 'code', 'name']);

        if ($run) {
            $filters = $request->validate([
                'party_id' => 'required|integer|exists:parties,id',
                'item_id' => 'required|integer|exists:items,id',
                'from' => 'required|date_format:Y-m-d',
                'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            ]);
            $from = $filters['from'];
            $to = $filters['to'];
            $selectedParty = Party::findOrFail($filters['party_id']);
            $selectedItem = Item::findOrFail($filters['item_id']);
            $data = $reports->partyItemInvoicesReport('sales', (int) $selectedParty->id, (int) $selectedItem->id, $from, $to);
        }

        return view('reports.customer-item-sales', compact('from', 'to', 'parties', 'items', 'selectedParty', 'selectedItem', 'data', 'run'));
    }

    public function purchasesBySupplier(Request $request, ReportService $reports)
    {
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $selectedParty = null;
        $selectedItem = null;
        $data = null;
        $run = $request->boolean('run');
        $parties = Party::where('active', true)->orderByRaw('CAST(code AS UNSIGNED)')->get(['id', 'code', 'name']);
        $items = Item::orderByRaw('CAST(code AS UNSIGNED)')->get(['id', 'code', 'name']);

        if ($run) {
            $filters = $request->validate([
                'party_id' => 'required|integer|exists:parties,id',
                'item_id' => 'required|integer|exists:items,id',
                'from' => 'required|date_format:Y-m-d',
                'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            ]);
            $from = $filters['from'];
            $to = $filters['to'];
            $selectedParty = Party::findOrFail($filters['party_id']);
            $selectedItem = Item::findOrFail($filters['item_id']);
            $data = $reports->partyItemInvoicesReport('purchases', (int) $selectedParty->id, (int) $selectedItem->id, $from, $to);
        }

        return view('reports.supplier-item-purchases', compact('from', 'to', 'parties', 'items', 'selectedParty', 'selectedItem', 'data', 'run'));
    }

    public function partyStatementPdf(Request $request, ReportService $reports, PdfExport $pdf)
    {
        $filters = $request->validate([
            'party_id' => 'required|integer|exists:parties,id',
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
        ]);
        $party = Party::findOrFail($filters['party_id']);
        $statement = $reports->partyStatement($party, $filters['from'], $filters['to']);
        $title = 'كشف حساب '.$party->name;
        $filename = 'party-statement-'.$party->code.'-'.$filters['from'].'-'.$filters['to'].'.pdf';

        return $pdf->download(
            view('pdf.party-statement', ['statement' => $statement, 'from' => $filters['from'], 'to' => $filters['to']])->render(),
            $filename,
            $title,
            ['statement' => true]
        );
    }

    public function itemCardPdf(Request $request, ReportService $reports, PdfExport $pdf)
    {
        $filters = $request->validate([
            'item_id' => 'required|integer|exists:items,id',
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'warehouse_id' => ['nullable', 'integer', Rule::exists('warehouses', 'id')->where('is_trade', false)],
        ]);
        $item = Item::findOrFail($filters['item_id']);
        $data = $reports->itemCard($item, $filters['from'], $filters['to'], isset($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null);
        $filename = 'item-card-'.$item->code.'-'.$filters['from'].'-'.$filters['to'].'.pdf';

        return $pdf->download(
            view('pdf.item-card', ['data' => $data])->render(),
            $filename,
            'حركة الصنف '.$item->name,
            ['statement' => true]
        );
    }

    public function show(Request $r, ReportService $svc, string $key)
    {
        $titles = array_merge(array_merge(...array_values(self::GROUPS)), ['book_totals' => 'تجميع المبيعات حسب دفتر الأذون']);
        abort_unless(isset($titles[$key]), 404);
        $from = $r->query('from', now()->startOfMonth()->toDateString());
        $to = $r->query('to', now()->toDateString());
        $data = null;
        $run = $r->boolean('run');
        $f = ['parties' => Party::orderByRaw('CAST(code AS UNSIGNED)')->get(), 'items' => Item::orderByRaw('CAST(code AS UNSIGNED)')->get(),
            'warehouses' => Warehouse::orderBy('id')->get(), 'treasuries' => Treasury::orderBy('id')->get()];
        $wh = (int) $r->query('warehouse_id', Warehouse::where('is_trade', false)->value('id'));

        if ($run) {
            $data = match ($key) {
                'party_statement' => ($p = Party::find($r->query('party_id'))) ? $svc->partyStatement($p, $from, $to) : null,
                'party_balances' => $svc->partyBalances(),
                'item_card' => ($i = Item::find($r->query('item_id'))) ? $svc->itemCard($i, $from, $to, $r->query('warehouse_id') ?: null) : null,
                'item_detail' => ($i = Item::find($r->query('item_id'))) ? $svc->itemDetail($i, $from, $to) : null,
                'stock_balances' => $svc->stockBalances($r->query('warehouse_id') ?: null),
                'book_totals' => ($r->query('to_no') >= $r->query('from_no') && $r->query('from_no') >= 1) ? $svc->bookTotals($wh, (int) $r->query('from_no'), (int) $r->query('to_no')) : null,
                'sales' => $svc->invoicesReport('sale', $from, $to),
                'purchases' => $svc->invoicesReport('purchase', $from, $to),
                'treasury_statement' => ($t = Treasury::find($r->query('treasury_id'))) ? $svc->treasuryStatement($t, $from, $to) : null,
                'modified_invoices' => $svc->modifiedInvoices(),
            };
        }

        return view('reports.show', ['key' => $key, 'title' => $titles[$key], 'from' => $from, 'to' => $to, 'data' => $data, 'run' => $run, 'wh' => $wh, 'q' => $r->query()] + $f);
    }
}
