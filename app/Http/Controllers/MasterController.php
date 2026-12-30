<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Party;
use App\Models\Stock;
use App\Models\Treasury;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PartyLedger;
use App\Services\StockService;
use App\Services\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

/** الأطراف، الأصناف، المخازن، الخزائن، المستخدمون */
class MasterController extends Controller
{
    private function editCategories(): array
    {
        return [
            'parties' => ['title' => 'العملاء والموردون', 'description' => 'تعديل أسماء العملاء والموردين.', 'model' => Party::class, 'max' => 150],
            'items' => ['title' => 'الأصناف', 'description' => 'تعديل أسماء الأصناف المسجلة.', 'model' => Item::class, 'max' => 150],
            'treasuries' => ['title' => 'الخزائن والبنوك', 'description' => 'تعديل أسماء الخزائن والحسابات البنكية.', 'model' => Treasury::class, 'max' => 100],
            'warehouses' => ['title' => 'المخازن', 'description' => 'تعديل أسماء المخازن.', 'model' => Warehouse::class, 'max' => 100],
        ];
    }

    public function edits()
    {
        return view('edits.index', ['categories' => $this->editCategories()]);
    }

    public function editCategory(Request $request, string $type)
    {
        $categories = $this->editCategories();
        abort_unless(isset($categories[$type]), 404);

        $category = $categories[$type];
        $model = $category['model'];
        $q = trim((string) $request->query('q', ''));
        $records = $q === '' ? collect() : $model::query()
            ->where(fn ($query) => $query->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"))
            ->orderBy('name')
            ->limit(100)
            ->get();
        $selected = $request->filled('record_id')
            ? $model::query()->findOrFail($request->query('record_id'))
            : null;

        return view('edits.category', compact('category', 'type', 'q', 'records', 'selected'));
    }

    public function updateName(Request $request, string $type)
    {
        $categories = $this->editCategories();
        abort_unless(isset($categories[$type]), 404);
        $permission = match ($type) {
            'parties' => 'parties.edit',
            'items' => 'products.edit',
            'treasuries' => 'treasuries.edit',
            'warehouses' => 'warehouses.edit',
        };
        abort_unless($request->user()->can($permission), 403, 'ليس لديك صلاحية لتعديل هذه البيانات.');

        $category = $categories[$type];
        $data = $request->validate([
            'record_id' => 'required|integer',
            'name' => ['required', 'string', 'max:'.$category['max']],
        ]);
        $model = $category['model'];
        $record = $model::query()->findOrFail($data['record_id']);
        $record->name = $data['name'];
        $record->save();

        return redirect()->route('edits.category', [
            'type' => $type,
            'q' => $data['name'],
            'record_id' => $record->getKey(),
        ])->with('ok', 'تم حفظ التعديل بنجاح.');
    }

    public function parties(Request $r, PartyLedger $ledger)
    {
        $q = trim((string) $r->query('q'));
        $balanceView = in_array($r->query('balance'), ['debtors', 'creditors'], true) ? $r->query('balance') : 'all';
        $query = Party::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$q}%")
                ->orWhere('code', $q)))
            ->withCount(['invoices', 'vouchers'])
            ->withMax('invoices as latest_invoice_activity', 'updated_at')
            ->withMax('vouchers as latest_voucher_activity', 'updated_at')
            ->orderByRaw('(invoices_count + vouchers_count) DESC')
            ->orderByRaw('CASE
                WHEN latest_invoice_activity IS NULL THEN latest_voucher_activity
                WHEN latest_voucher_activity IS NULL THEN latest_invoice_activity
                WHEN latest_invoice_activity >= latest_voucher_activity THEN latest_invoice_activity
                ELSE latest_voucher_activity
            END DESC')
            ->orderByRaw('CAST(code AS UNSIGNED)');

        if ($balanceView === 'all') {
            $parties = $query->paginate(25)->withQueryString();
            $parties->getCollection()->each(fn ($party) => $party->live = $ledger->balance($party));
        } else {
            $matches = $query->get();
            $matches->each(fn ($party) => $party->live = $ledger->balance($party));
            $matches = $matches->filter(fn ($party) => $balanceView === 'debtors' ? $party->live > 0 : $party->live < 0);
            $page = max((int) $r->query('page', 1), 1);
            $parties = new LengthAwarePaginator(
                $matches->forPage($page, 25)->values(),
                $matches->count(),
                25,
                $page,
                ['path' => $r->url(), 'query' => $r->query()]
            );
        }

        return view('parties.index', ['parties' => $parties, 'q' => $q, 'balanceView' => $balanceView]);
    }

    public function partyStore(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:200', 'opening_balance' => 'nullable|numeric']);
        Party::create($d + ['code' => Support::nextCode('parties'), 'opening_balance' => $d['opening_balance'] ?? 0]);

        return back()->with('ok', 'تمت إضافة الطرف.');
    }

    public function partyQuickStore(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:200']);
        $party = Party::create($d + ['code' => Support::nextCode('parties')]);

        return response()->json(['party' => [
            'id' => $party->id,
            'code' => (string) $party->code,
            'name' => $party->name,
            'label' => $party->label(),
        ]], 201);
    }

    public function partyUpdate(Request $r, Party $party)
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:200', 'opening_balance' => 'nullable|numeric']);
        $party->update($d + ['active' => $r->boolean('active', true)]);

        return back()->with('ok', 'تم تعديل بيانات الطرف.');
    }

    public function items(Request $request, StockService $stock)
    {
        $q = trim((string) $request->query('q'));
        $warehouses = Warehouse::where('is_trade', false)->orderByRaw('CAST(code AS UNSIGNED)')->get();
        $warehouseId = $request->query('warehouse_id');
        $warehouseId = is_scalar($warehouseId) && ctype_digit((string) $warehouseId) ? (int) $warehouseId : null;
        if (! $warehouses->contains('id', $warehouseId)) {
            $warehouseId = null;
        }

        $items = Item::query()
            ->when($warehouseId, fn ($query) => $query->whereHas('stocks', fn ($query) => $query->where('warehouse_id', $warehouseId)))
            ->orderBy('name')
            ->orderByRaw('CAST(code AS UNSIGNED)')
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query->where('code', $q)->orWhere('name', 'like', "%{$q}%")))
            ->get()
            ->each(fn ($i) => $i->total_qty = $stock->qty($i->id, $warehouseId));

        $itemSuggestions = Item::query()
            ->when($warehouseId, fn ($query) => $query->whereHas('stocks', fn ($query) => $query->where('warehouse_id', $warehouseId)))
            ->orderByRaw('CAST(code AS UNSIGNED)')
            ->get(['id', 'name', 'code'])
            ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'code' => (string) $item->code])
            ->values();

        return view('items.index', [
            'items' => $items,
            'warehouses' => $warehouses,
            'selectedWarehouseId' => $warehouseId,
            'q' => $q,
            'itemSuggestions' => $itemSuggestions,
        ]);
    }

    public function itemStore(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:150',
            'category' => 'nullable|string|max:80',
            'unit' => 'required|string|max:20',
            'min_qty' => 'nullable|numeric|min:0',
            'warehouse_id' => ['required', 'integer', Rule::exists('warehouses', 'id')->where('is_trade', 0)],
        ]);
        $warehouseId = (int) $d['warehouse_id'];
        unset($d['warehouse_id']);

        DB::transaction(function () use ($d, $warehouseId) {
            $item = Item::create($d + ['code' => Support::nextCode('items'), 'min_qty' => $d['min_qty'] ?? 0]);
            Stock::create(['item_id' => $item->id, 'warehouse_id' => $warehouseId, 'qty' => 0]);
        });

        return back()->with('ok', 'تمت إضافة الصنف.');
    }

    public function itemUpdate(Request $r, Item $item)
    {
        $item->update($r->validate(['name' => 'required|string|max:150', 'category' => 'nullable|string|max:80', 'unit' => 'required|string|max:20', 'min_qty' => 'nullable|numeric|min:0']));

        return back()->with('ok', 'تم تعديل الصنف.');
    }

    public function warehouses()
    {
        return view('warehouses.index', ['warehouses' => Warehouse::orderByRaw('CAST(code AS UNSIGNED)')->get()]);
    }

    public function warehouseStore(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'location' => 'nullable|string|max:150']);
        Warehouse::create($d + ['code' => Support::nextCode('warehouses'), 'is_trade' => $r->boolean('is_trade')]);

        return back()->with('ok', 'تمت إضافة المخزن.');
    }

    public function treasuries()
    {
        return view('treasuries.index', ['treasuries' => Treasury::orderByRaw('CAST(code AS UNSIGNED)')->get()]);
    }

    public function treasuryStore(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'kind' => 'required|in:cash,bank', 'opening_balance' => 'nullable|numeric']);
        Treasury::create($d + ['code' => Support::nextCode('treasuries'), 'opening_balance' => $d['opening_balance'] ?? 0]);

        return back()->with('ok', 'تمت إضافة الخزينة.');
    }

    public function users()
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        return view('users', ['users' => User::orderBy('id')->get()]);
    }

    public function userStore(Request $r)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|unique:users', 'password' => 'required|string|min:8', 'role' => 'required|in:admin,accountant']);
        User::create($d);

        return back()->with('ok', 'تمت إضافة المستخدم.');
    }
}
