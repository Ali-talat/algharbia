<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Item;
use App\Models\Party;
use App\Models\Treasury;
use App\Models\Voucher;
use App\Services\StockService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function partySuggestions(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if ($q === '') {
            return response()->json([]);
        }

        $parties = Party::where('active', true)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            })
            ->orderByRaw('CAST(code AS UNSIGNED)')
            ->limit(12)
            ->get(['id', 'code', 'name']);

        return response()->json($parties);
    }

    public function searchParty(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if ($q === '') {
            return back()->withErrors(['party_search' => 'اكتب اسم العميل أو المورد للبحث.']);
        }

        $party = $request->filled('party_id')
            ? Party::where('active', true)->find($request->input('party_id'))
            : Party::where('code', $q)
                ->orWhere('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orderByRaw('CAST(code AS UNSIGNED)')
                ->first();

        if (! $party) {
            return redirect()->route('parties', ['q' => $q])->withErrors(['party_search' => 'لم يتم العثور على عميل بهذا الاسم.']);
        }

        return redirect()->route('reports.show', [
            'key' => 'party_statement',
            'run' => 1,
            'party_id' => $party->id,
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
        ]);
    }

    public function searchDocument(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $type = (string) $request->query('type');
        if ($q === '' || ! in_array($type, ['purchase', 'sale', 'receipt', 'payment'], true)) {
            return back()->withErrors(['search' => 'اكتب رقم المستند أو الصنف واختر نوع البحث.']);
        }
        if ($type === 'purchase') {
            $invoice = Invoice::whereIn('type', ['purchase', 'preturn', 'pdebit'])->where('no', $q)->first();
            if ($request->expectsJson()) {
                return response()->json($invoice
                    ? ['kind' => 'invoice', 'id' => $invoice->id]
                    : ['redirect' => route('invoices.index', ['side' => 'purchases', 'type' => 'purchase', 'q' => $q])]);
            }
            return $invoice ? redirect()->route('invoices.show', $invoice) : redirect()->route('invoices.index', ['side' => 'purchases', 'type' => 'purchase', 'q' => $q]);
        }
        if ($type === 'sale') {
            $invoice = Invoice::whereIn('type', ['sale', 'sreturn', 'scredit'])->where('no', $q)->first();
            if ($request->expectsJson()) {
                return response()->json($invoice
                    ? ['kind' => 'invoice', 'id' => $invoice->id]
                    : ['redirect' => route('invoices.index', ['side' => 'sales', 'type' => 'sale', 'q' => $q])]);
            }
            return $invoice ? redirect()->route('invoices.show', $invoice) : redirect()->route('invoices.index', ['side' => 'sales', 'type' => 'sale', 'q' => $q]);
        }
        if (in_array($type, ['receipt', 'payment'], true)) {
            $voucher = Voucher::where('type', $type)->where('no', $q)->first();
            if ($request->expectsJson()) {
                return response()->json($voucher
                    ? ['kind' => 'voucher', 'id' => $voucher->id]
                    : ['redirect' => route('vouchers.index', ['type' => $type, 'q' => $q])]);
            }
            $mode = $voucher ? ($voucher->party_id ? 'party' : 'expense') : null;
            return redirect()->route('vouchers.index', array_filter(['type' => $type, 'mode' => $mode, 'q' => $q]));
        }
        return redirect()->route('items', ['q' => $q]);
    }

    public function setBusinessDate(Request $request)
    {
        $validated = $request->validate([
            'business_date' => 'required|date_format:Y-m-d',
        ]);

        \App\Services\BusinessDate::set($validated['business_date']);

        return back()->with('ok', 'تم تحديث تاريخ الفواتير والسندات الافتراضي.');
    }

    public function __invoke(StockService $stock)
    {
        $treasuries = Treasury::where('active', true)->get()->each(fn ($t) => $t->bal = $t->balance());
        $low = Item::where('active', true)->get()->filter(fn ($i) => (float) $i->min_qty > 0 && $stock->qty($i->id) < (float) $i->min_qty);

        return view('dashboard', compact('treasuries', 'low') + [
            'cheques' => Voucher::with('party')->where('pay_method', 'check')->where('status', 'posted')->where('cheque_status', 'pending')->orderBy('cheque_due')->limit(8)->get(),
            'partyCount' => Party::count(),
        ]);
    }
}
