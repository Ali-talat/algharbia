<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\Transfer;
use App\Models\Treasury;
use App\Models\Voucher;
use App\Services\TransferService;
use App\Services\VoucherService;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function __construct(private VoucherService $svc)
    {
    }

    public function index(Request $request, string $type)
    {
        abort_unless(in_array($type, ['receipt', 'payment'], true), 404);
        $mode = in_array($request->query('mode'), ['party', 'expense'], true) ? $request->query('mode') : 'party';
        $editId = ! $request->boolean('view') && $request->filled('edit')
            ? $request->integer('edit')
            : null;

        return view('vouchers.index', [
            'type' => $type,
            'mode' => $mode,
            'showAll' => $request->boolean('view'),
            'editId' => $editId,
        ]);
    }

    public function store(Request $r)
    {
        $v = $this->svc->create($r->except('_token'));
        session()->push('sess.voucher.'.$v->type, $v->id);

        if ($r->expectsJson()) {
            $v->load(['party', 'treasury']);

            return response()->json([
                'ok' => true,
                'message' => 'تم ترحيل '.$v->title(),
                'voucher' => [
                    'id' => $v->id,
                    'no' => $v->no,
                    'date' => $v->date->format('d/m/Y'),
                    'party' => $v->party->name ?? $v->category,
                    'treasury' => $v->treasury->name,
                    'amount' => number_format((float) $v->amount, 2),
                    'pay_method' => $v->pay_method,
                    'status' => $v->status,
                ],
            ]);
        }

        return redirect()->route('vouchers.index', $v->type)->with('ok', 'تم ترحيل '.$v->title().' وتحديث الخزينة.');
    }

    public function cancel(Request $r, Voucher $voucher)
    {
        $this->svc->cancel($voucher, (string) $r->input('reason'));

        return back()->with('ok', 'تم إلغاء السند.');
    }

    public function cheque(Request $r, Voucher $voucher)
    {
        $this->svc->setChequeStatus($voucher, (string) $r->input('cheque_status'));

        return back()->with('ok', 'تم تحديث حالة الشيك.');
    }

    public function transferStore(Request $r, TransferService $svc)
    {
        $svc->create($r->except('_token'));

        return back()->with('ok', 'تم التحويل بين الخزينتين.');
    }

    public function transferCancel(Request $r, Transfer $transfer, TransferService $svc)
    {
        $svc->cancel($transfer, (string) $r->input('reason', 'إلغاء'));

        return back()->with('ok', 'تم إلغاء التحويل.');
    }

    private function lookups(): array
    {
        return ['parties' => Party::where('active', true)->orderByRaw('CAST(code AS UNSIGNED)')->get(), 'treasuries' => Treasury::where('active', true)->get()->each(fn ($t) => $t->bal = $t->balance())];
    }
}
