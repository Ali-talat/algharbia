<?php

namespace App\Http\Middleware;

use App\Models\Invoice;
use App\Models\Voucher;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDocumentPermission
{
    public function handle(Request $request, Closure $next, string $document, string $action): Response
    {
        $resource = match ($document) {
            'invoice' => $this->invoiceResource($request),
            'voucher' => $this->voucherResource($request),
            default => null,
        };

        abort_if($resource === null, 404);

        if ($action === 'write') {
            $editing = $request->route()->getName() === 'invoices.check' && $request->filled('editing');
            $action = $editing ? 'edit' : 'create';
        }

        abort_unless($request->user()?->can("{$resource}.{$action}"), 403, 'ليس لديك صلاحية لتنفيذ هذا الإجراء.');

        return $next($request);
    }

    private function invoiceResource(Request $request): ?string
    {
        $invoice = $request->route('invoice');
        if ($invoice) {
            $type = $invoice instanceof Invoice
                ? $invoice->type
                : Invoice::whereKey($invoice)->value('type');
        } elseif (in_array($request->route()->getName(), ['invoices.store', 'invoices.check'], true)) {
            if ($request->route()->getName() === 'invoices.check' && $request->filled('editing')) {
                $editingId = filter_var($request->input('editing'), FILTER_VALIDATE_INT);
                abort_unless($editingId && $editingId > 0, 404);
                $type = Invoice::whereKey($editingId)->value('type');
                abort_if($type === null, 404);
            } else {
                $type = $request->input('type');
            }
        } else {
            $type = $request->route('type');
            if (! $type && $request->route('side')) {
                $type = $request->route('side') === 'purchases' ? 'purchase' : 'sale';
            }
        }

        return match ($type) {
            'purchase', 'preturn', 'pdebit' => 'purchases',
            'sale', 'sreturn', 'scredit' => 'sales',
            default => null,
        };
    }

    private function voucherResource(Request $request): ?string
    {
        $type = $request->route('type');
        if (! $type && $request->route('voucher')) {
            $voucher = $request->route('voucher');
            $type = $voucher instanceof Voucher
                ? $voucher->type
                : Voucher::whereKey($voucher)->value('type');
        }

        return match ($type) {
            'receipt' => 'receipts',
            'payment' => 'payments',
            default => null,
        };
    }
}
