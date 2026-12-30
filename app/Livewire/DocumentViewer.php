<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Voucher;
use Livewire\Attributes\On;
use Livewire\Component;

class DocumentViewer extends Component
{
    public ?array $document = null;
    public ?array $linkedDocument = null;
    public array $navigationIds = [];

    #[On('open-document')]
    public function openDocument(string $kind, int $id, array $ids = []): void
    {
        if ($kind === 'invoice') {
            $this->navigationIds = array_values(array_unique(array_map('intval', $ids)));
            $this->openInvoice($id);
            return;
        }

        if ($kind === 'voucher') {
            $this->navigationIds = [];
            $this->openVoucher($id);
        }
    }

    public function previousDocument(): void
    {
        $this->moveDocument($this->navigationIds ? -1 : 1);
    }

    public function nextDocument(): void
    {
        $this->moveDocument($this->navigationIds ? 1 : -1);
    }

    #[On('close-document')]
    public function closeDocument(): void
    {
        $this->document = null;
        $this->linkedDocument = null;
        $this->navigationIds = [];
    }

    #[On('close-linked-document')]
    public function closeLinkedDocument(): void
    {
        $this->linkedDocument = null;
    }

    public function openLinkedInvoice(int $id): void
    {
        $invoice = Invoice::with(['party', 'warehouse', 'treasury', 'lines.item', 'creator', 'linked', 'children'])
            ->findOrFail($id);
        $resource = in_array($invoice->type, ['purchase', 'preturn', 'pdebit'], true) ? 'purchases' : 'sales';
        abort_unless(auth()->user()?->can("{$resource}.view"), 403, 'ليس لديك صلاحية لعرض هذا المستند.');

        $lastEdit = ActivityLog::with('user')
            ->where('loggable_type', $invoice->getMorphClass())
            ->where('loggable_id', $invoice->id)
            ->where('action', 'تعديل')
            ->latest('id')
            ->first();
        $linkedSale = $invoice->type === 'purchase'
            ? $invoice->children->firstWhere('type', 'sale')
            : null;
        $linkedPurchase = $invoice->type === 'sale' ? $invoice->linked : null;

        $this->linkedDocument = [
            'id' => $invoice->id,
            'no' => $invoice->no,
            'title' => $invoice->title(),
            'side' => Invoice::TYPES[$invoice->type]['side'],
            'status' => $invoice->status,
            'partyLabel' => in_array($invoice->type, ['sale', 'sreturn', 'scredit'], true) ? 'العميل' : 'المورد',
            'party' => $invoice->party->name,
            'date' => $invoice->date->format('d/m/Y'),
            'warehouse' => $invoice->warehouse?->name ?? '—',
            'paymentType' => ['credit' => 'آجل', 'cash' => 'نقدي', 'partial' => 'جزئي'][$invoice->payment_type] ?? '—',
            'treasury' => $invoice->treasury?->name,
            'paid' => number_format((float) $invoice->paid_amount, 2),
            'creator' => $invoice->creator?->name ?? 'غير معروف',
            'createdAt' => $invoice->created_at?->format('d/m/Y H:i') ?? '—',
            'editor' => $lastEdit ? ($lastEdit->user?->name ?? 'غير معروف') : null,
            'editedAt' => $lastEdit?->created_at?->format('d/m/Y H:i'),
            'ref' => $invoice->ref_no,
            'linkedSaleNo' => $linkedSale?->no,
            'linkedSaleId' => $linkedSale?->id,
            'linkedPurchaseNo' => $linkedPurchase?->no,
            'linkedPurchaseId' => $linkedPurchase?->id,
            'description' => $invoice->description,
            'isNote' => $invoice->isNote(),
            'amount' => number_format((float) $invoice->amount, 2),
            'reason' => $invoice->reason,
            'discount' => number_format((float) $invoice->discount, 2),
            'total' => number_format($invoice->total(), 2),
            'lines' => $invoice->lines->map(fn ($line) => [
                'item' => $line->item->name,
                'code' => $line->item->code,
                'qty' => rtrim(rtrim(number_format((float) $line->qty, 3), '0'), '.'),
                'price' => number_format((float) $line->price, 2),
                'discount' => number_format((float) $line->discount, 2),
                'total' => number_format($line->total(), 2),
            ])->all(),
        ];
    }

    private function openInvoice(int $id): void
    {
        $invoice = Invoice::with(['party', 'warehouse', 'treasury', 'lines.item', 'creator', 'linked', 'children'])
            ->findOrFail($id);
        $resource = in_array($invoice->type, ['purchase', 'preturn', 'pdebit'], true) ? 'purchases' : 'sales';
        abort_unless(auth()->user()?->can("{$resource}.view"), 403, 'ليس لديك صلاحية لعرض هذا المستند.');
        $lastEdit = ActivityLog::with('user')
            ->where('loggable_type', $invoice->getMorphClass())
            ->where('loggable_id', $invoice->id)
            ->where('action', 'تعديل')
            ->latest('id')
            ->first();

        $ids = $this->navigationIds ?: Invoice::where('type', $invoice->type)
            ->orderByDesc('no')
            ->pluck('id')
            ->map(fn ($invoiceId) => (int) $invoiceId)
            ->all();
        $index = array_search($invoice->id, $ids, true);
        $linkedSale = $invoice->type === 'purchase'
            ? $invoice->children->firstWhere('type', 'sale')
            : null;
        $linkedPurchase = $invoice->type === 'sale' ? $invoice->linked : null;

        $this->document = [
            'kind' => 'invoice',
            'side' => Invoice::TYPES[$invoice->type]['side'],
            'id' => $invoice->id,
            'no' => $invoice->no,
            'title' => $invoice->title(),
            'date' => $invoice->date->format('d/m/Y'),
            'partyLabel' => in_array($invoice->type, ['sale', 'sreturn', 'scredit'], true) ? 'العميل' : 'المورد',
            'party' => $invoice->party->name,
            'warehouse' => $invoice->warehouse?->name ?? '—',
            'paymentType' => ['credit' => 'آجل', 'cash' => 'نقدي', 'partial' => 'جزئي'][$invoice->payment_type] ?? '—',
            'creator' => $invoice->creator?->name ?? 'غير معروف',
            'createdAt' => $invoice->created_at?->format('d/m/Y H:i') ?? '—',
            'editor' => $lastEdit ? ($lastEdit->user?->name ?? 'غير معروف') : null,
            'editedAt' => $lastEdit?->created_at?->format('d/m/Y H:i'),
            'treasury' => $invoice->treasury?->name,
            'paid' => number_format((float) $invoice->paid_amount, 2),
            'ref' => $invoice->ref_no,
            'linkedSaleNo' => $linkedSale?->no,
            'linkedSaleUrl' => $linkedSale ? route('invoices.show', $linkedSale) : null,
            'linkedSaleId' => $linkedSale?->id,
            'linkedPurchaseNo' => $linkedPurchase?->no,
            'linkedPurchaseUrl' => $linkedPurchase ? route('invoices.show', $linkedPurchase) : null,
            'linkedPurchaseId' => $linkedPurchase?->id,
            'total' => number_format($invoice->total(), 2),
            'discount' => number_format((float) $invoice->discount, 2),
            'status' => $invoice->status,
            'isNote' => $invoice->isNote(),
            'amount' => number_format((float) $invoice->amount, 2),
            'reason' => $invoice->reason,
            'description' => $invoice->description,
            'editUrl' => route('invoices.edit', $invoice),
            'lines' => $invoice->lines->map(fn ($line) => [
                'item' => $line->item->name,
                'code' => $line->item->code,
                'qty' => rtrim(rtrim(number_format((float) $line->qty, 3), '0'), '.'),
                'price' => number_format((float) $line->price, 2),
                'discount' => number_format((float) $line->discount, 2),
                'total' => number_format($line->total(), 2),
            ])->all(),
            'hasPrevious' => $this->navigationIds
                ? $index !== false && $index > 0
                : $index !== false && $index < count($ids) - 1,
            'hasNext' => $this->navigationIds
                ? $index !== false && $index < count($ids) - 1
                : $index !== false && $index > 0,
        ];
    }

    private function openVoucher(int $id): void
    {
        $voucher = Voucher::with(['party', 'treasury', 'creator'])->findOrFail($id);
        $resource = $voucher->type === 'receipt' ? 'receipts' : 'payments';
        abort_unless(auth()->user()?->can("{$resource}.view"), 403, 'ليس لديك صلاحية لعرض هذا المستند.');
        $lastEdit = ActivityLog::with('user')
            ->where('loggable_type', $voucher->getMorphClass())
            ->where('loggable_id', $voucher->id)
            ->where('action', 'تعديل')
            ->latest('id')
            ->first();

        $ids = Voucher::where('type', $voucher->type)
            ->orderByDesc('date')
            ->orderByDesc('no')
            ->pluck('id')
            ->map(fn ($voucherId) => (int) $voucherId)
            ->all();
        $index = array_search($voucher->id, $ids, true);

        $this->document = [
            'kind' => 'voucher',
            'id' => $voucher->id,
            'type' => $voucher->type,
            'mode' => $voucher->party_id ? 'party' : 'expense',
            'no' => $voucher->no,
            'title' => $voucher->title(),
            'date' => $voucher->date->format('d/m/Y'),
            'partyLabel' => $voucher->party_id ? 'الطرف' : 'بند المصروف / الإيراد',
            'party' => $voucher->party?->name ?? $voucher->category ?? '—',
            'treasury' => $voucher->treasury?->name ?? '—',
            'amount' => number_format((float) $voucher->amount, 2),
            'payMethod' => $voucher->pay_method === 'check' ? 'شيك' : 'نقدي',
            'chequeNo' => $voucher->cheque_no,
            'chequeBank' => $voucher->cheque_bank,
            'chequeDue' => $voucher->cheque_due?->format('d/m/Y'),
            'chequeStatus' => $voucher->cheque_status ? (Voucher::CHEQUE[$voucher->cheque_status] ?? $voucher->cheque_status) : null,
            'description' => $voucher->description,
            'status' => $voucher->status,
            'creator' => $voucher->creator?->name ?? 'غير معروف',
            'createdAt' => $voucher->created_at?->format('d/m/Y H:i') ?? '—',
            'editor' => $lastEdit ? ($lastEdit->user?->name ?? 'غير معروف') : null,
            'editedAt' => $lastEdit?->created_at?->format('d/m/Y H:i'),
            'canEdit' => auth()->user()?->can("{$resource}.edit") ?? false,
            'hasPrevious' => $index !== false && $index < count($ids) - 1,
            'hasNext' => $index !== false && $index > 0,
        ];
    }

    private function moveDocument(int $offset): void
    {
        if (! $this->document) {
            return;
        }

        if ($this->document['kind'] === 'invoice') {
            $invoice = Invoice::find($this->document['id']);
            if (! $invoice) {
                return;
            }
            $ids = $this->navigationIds ?: Invoice::where('type', $invoice->type)->orderByDesc('no')->pluck('id')->all();
        } else {
            $voucher = Voucher::find($this->document['id']);
            if (! $voucher) {
                return;
            }
            $ids = Voucher::where('type', $voucher->type)
                ->orderByDesc('date')
                ->orderByDesc('no')
                ->pluck('id')
                ->all();
        }

        $index = array_search((int) $this->document['id'], array_map('intval', $ids), true);
        $targetIndex = $index === false ? -1 : $index + $offset;

        if (! isset($ids[$targetIndex])) {
            return;
        }

        if ($this->document['kind'] === 'invoice') {
            $this->openInvoice((int) $ids[$targetIndex]);
        } else {
            $this->openVoucher((int) $ids[$targetIndex]);
        }
    }

    public function render()
    {
        return view('livewire.document-viewer');
    }
}
