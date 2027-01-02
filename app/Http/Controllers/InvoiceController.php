<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Party;
use App\Models\Treasury;
use App\Models\Warehouse;
use App\Services\InvoiceService;
use App\Services\PdfExport;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $svc)
    {
    }

    public function index(Request $r, string $side)
    {
        abort_unless(in_array($side, ['purchases', 'sales'], true), 404);
        $types = array_keys(array_filter(Invoice::TYPES, fn ($t) => $t['side'] === $side));
        $type = in_array($r->query('type'), $types, true) ? $r->query('type') : $types[0];
        $q = trim((string) $r->query('q'));
        $unpriced = $r->boolean('unpriced') && in_array($type, ['purchase', 'sale'], true);
        [$from, $to] = $this->invoiceDateRange($r, $unpriced);
        $warehouseId = $this->invoiceWarehouseId($r);
        $warehouses = Warehouse::where('active', true)->orderBy('id')->get();
        $list = $this->invoiceList($type, $q, $unpriced, $from, $to, $warehouseId)->paginate(25)->withQueryString();

        return view('invoices.index', compact('side', 'types', 'type', 'list', 'q', 'unpriced', 'from', 'to', 'warehouseId', 'warehouses'));
    }

    public function exportListPdf(Request $r, string $side, PdfExport $pdf)
    {
        abort_unless(in_array($side, ['purchases', 'sales'], true), 404);
        $types = array_keys(array_filter(Invoice::TYPES, fn ($t) => $t['side'] === $side));
        $type = in_array($r->query('type'), $types, true) ? $r->query('type') : $types[0];
        $q = trim((string) $r->query('q'));
        $unpriced = $r->boolean('unpriced') && in_array($type, ['purchase', 'sale'], true);
        [$from, $to] = $this->invoiceDateRange($r, $unpriced);
        $warehouseId = $this->invoiceWarehouseId($r);
        $invoices = $this->invoiceList($type, $q, $unpriced, $from, $to, $warehouseId)->get();
        $title = $unpriced
            ? ($side === 'sales' ? 'فواتير المبيعات غير المسعرة' : 'فواتير المشتريات غير المسعرة')
            : Invoice::TYPES[$type]['list'];

        return $pdf->download(
            view('pdf.invoice-list', compact('invoices', 'side', 'title', 'q'))->render(),
            'invoices-'.$type.'.pdf',
            $title
        );
    }

    public function create(Request $r, string $type)
    {
        abort_unless(isset(Invoice::TYPES[$type]), 404);

        $ids = session('sess.'.$type, []);
        $ids = array_values(array_unique(array_map('intval', $ids)));
        session(['sess.'.$type => $ids]);
        $recent = $ids ? Invoice::with(['party', 'lines'])->whereIn('id', $ids)->orderBy('no')->get() : collect();

        return view('invoices.form', $this->formData($type) + ['invoice' => null, 'recent' => $recent]);
    }

    public function store(Request $r)
    {
        $inv = $this->svc->create($this->payload($r));
        session()->push('sess.'.$inv->type, $inv->id); // قائمة مستندات الجلسة أسفل النموذج للمراجعة

        return redirect()->route('invoices.create', $inv->type)->with('ok', 'تم حفظ '.$inv->title().'.')->with('last', $inv->id);
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['lines.item', 'party', 'warehouse', 'treasury', 'linked', 'children', 'creator']);
        $logs = ActivityLog::with('user')->where('loggable_type', $invoice->getMorphClass())->where('loggable_id', $invoice->id)->orderBy('id')->get();
        $lastEdit = $logs->where('action', 'تعديل')->last();

        return view('invoices.show', compact('invoice', 'logs', 'lastEdit'));
    }

    public function exportPdf(Invoice $invoice, PdfExport $pdf)
    {
        $invoice->load(['lines.item', 'party', 'warehouse', 'treasury']);
        $title = $invoice->title();

        return $pdf->download(
            view('pdf.invoice', compact('invoice'))->render(),
            'invoice-'.$invoice->type.'-'.$invoice->no.'.pdf',
            $title
        );
    }

    public function edit(Invoice $invoice)
    {
        abort_if($invoice->status === 'cancelled', 404);
        $invoice->load(['lines', 'children.lines']);

        $lockedWarehouseId = $invoice->type === 'sale' && $invoice->linked_invoice_id
            ? $invoice->warehouse_id
            : null;

        return view('invoices.form', $this->formData($invoice->type, $lockedWarehouseId) + ['invoice' => $invoice, 'prev' => $this->neighbour($invoice, '<'), 'next' => $this->neighbour($invoice, '>')]);
    }

    public function update(Request $r, Invoice $invoice)
    {
        $inv = $this->svc->update($invoice, $this->payload($r));

        return redirect()->route('invoices.show', $inv)->with('ok', 'تم تعديل المستند.');
    }

    public function cancel(Request $r, Invoice $invoice)
    {
        $this->svc->cancel($invoice, (string) $r->input('reason'));

        return redirect()->route('invoices.show', $invoice)->with('ok', 'تم إلغاء المستند.');
    }

    /** تحذيرات تحتاج تأكيدًا قبل الحفظ (لا تمنعه) */
    public function check(Request $r)
    {
        $editing = $r->filled('editing') ? Invoice::with('lines')->find($r->input('editing')) : null;

        return response()->json(['warnings' => $this->svc->warnings($this->payload($r), $editing)]);
    }

    private function payload(Request $r): array
    {
        return $r->except(['_token', '_method', '_internal', 'linked_invoice_id']);
    }

    private function invoiceDateRange(Request $request, bool $unpriced): array
    {
        $rules = [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ];
        if ($request->filled('from') && $request->filled('to')) {
            $rules['to'] .= '|after_or_equal:from';
        }
        $dates = $request->validate($rules);
        $from = $dates['from'] ?? null;
        $to = $dates['to'] ?? null;

        if (! $unpriced) {
            return [$from, $to];
        }

        if (! $from && ! $to) {
            $from = now()->startOfMonth()->toDateString();
            $to = now()->toDateString();
        }

        return [$from, $to];
    }

    private function invoiceWarehouseId(Request $request): ?int
    {
        $warehouseId = $request->validate([
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
        ])['warehouse_id'] ?? null;

        return $warehouseId ? (int) $warehouseId : null;
    }

    private function invoiceList(string $type, string $q, bool $unpriced = false, ?string $from = null, ?string $to = null, ?int $warehouseId = null)
    {
        return Invoice::with(['party', 'warehouse', 'lines'])->where('type', $type)
            ->when($unpriced, fn ($query) => $query
                ->where('status', 'posted')
                ->whereHas('lines', fn ($lines) => $lines->where('price', '<=', 0))
                ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                ->when($to, fn ($query) => $query->whereDate('date', '<=', $to)))
            ->when(! $unpriced && $from, fn ($query) => $query->whereDate('date', '>=', $from))
            ->when(! $unpriced && $to, fn ($query) => $query->whereDate('date', '<=', $to))
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('no', $q)->orWhereHas('party', fn ($p) => $p->where('name', 'like', "%$q%")->orWhere('code', $q))))
            ->orderByDesc('no');
    }

    private function neighbour(Invoice $i, string $op): ?Invoice
    {
        return Invoice::where('type', $i->type)->where('status', 'posted')->where('no', $op, $i->no)->orderBy('no', $op === '<' ? 'desc' : 'asc')->first();
    }

    private function formData(string $type, ?int $lockedWarehouseId = null): array
    {
        $side = Invoice::TYPES[$type]['side'];
        $warehouses = Warehouse::where('active', true)
            ->when($type !== 'purchase', fn ($q) => $q->where(fn ($query) => $query
                ->where('is_trade', false)
                ->when($lockedWarehouseId, fn ($query) => $query->orWhere('id', $lockedWarehouseId))))
            ->orderBy('id')
            ->get();

        return [
            'type' => $type, 'side' => $side,
            'parties' => Party::where('active', true)->orderByRaw('CAST(code AS UNSIGNED)')->get(),
            'warehouses' => $warehouses,
            'defaultWarehouseId' => $warehouses->firstWhere('name', 'مخزن الخامات')?->id,
            'items' => Item::where('active', true)->orderByRaw('CAST(code AS UNSIGNED)')->get(),
            'treasuries' => Treasury::where('active', true)->get()->each(fn ($t) => $t->bal = $t->balance()),
        ];
    }
}
