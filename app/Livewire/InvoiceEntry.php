<?php

namespace App\Livewire;

use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class InvoiceEntry extends Component
{
    #[Locked]
    public string $type;

    public ?array $currentInvoice = null;

    public function mount(string $type): void
    {
        abort_unless(isset(Invoice::TYPES[$type]), 404);
        $this->type = $type;
    }

    public function check(array $data, InvoiceService $service): array
    {
        $this->ensureInvoiceType($data);
        $editingId = filter_var($data['editing'] ?? null, FILTER_VALIDATE_INT);
        $this->authorizeInvoice($editingId ? 'edit' : 'create');
        $editing = $editingId
            ? Invoice::with('lines')->where('type', $this->type)->find($editingId)
            : null;

        return $service->warnings($data, $editing);
    }

    public function store(array $data, InvoiceService $service): array
    {
        $this->ensureInvoiceType($data);
        $editingId = filter_var($data['editing'] ?? null, FILTER_VALIDATE_INT);
        $this->authorizeInvoice($editingId ? 'edit' : 'create');

        try {
            $invoice = $service->create($data);
        } catch (ValidationException $exception) {
            return ['errors' => $exception->errors()];
        }

        session()->push('sess.'.$invoice->type, $invoice->id);
        $invoice->load(['party', 'lines']);

        return [
            'invoice' => [
                'id' => $invoice->id,
                'no' => $invoice->no,
                'date' => $invoice->date->format('d/m/Y'),
                'party' => $invoice->party->name,
                'total' => number_format($invoice->total(), 2),
                'status' => $invoice->status,
                'url' => route('invoices.show', $invoice),
            ],
            'message' => 'تم حفظ '.$invoice->title(),
        ];
    }

    public function viewInvoice(int $id): void
    {
        abort_unless(in_array($id, $this->sessionInvoiceIds(), true), 404);

        $invoice = Invoice::with(['party', 'warehouse', 'treasury', 'lines.item'])
            ->where('type', $this->type)
            ->findOrFail($id);
        $this->authorizeInvoice('view', $invoice->type);
        $ids = $this->sessionInvoiceIds();
        $index = array_search($invoice->id, $ids, true);

        $this->currentInvoice = [
            'id' => $invoice->id,
            'no' => $invoice->no,
            'title' => $invoice->title(),
            'date' => $invoice->date->format('d/m/Y'),
            'party' => $invoice->party->name,
            'warehouse' => $invoice->warehouse?->name ?? '—',
            'paymentType' => ['credit' => 'آجل', 'cash' => 'نقدي', 'partial' => 'جزئي'][$invoice->payment_type] ?? '—',
            'treasury' => $invoice->treasury?->name,
            'paid' => number_format((float) $invoice->paid_amount, 2),
            'ref' => $invoice->ref_no,
            'total' => number_format($invoice->total(), 2),
            'discount' => number_format((float) $invoice->discount, 2),
            'status' => $invoice->status,
            'isNote' => $invoice->isNote(),
            'amount' => number_format((float) $invoice->amount, 2),
            'reason' => $invoice->reason,
            'description' => $invoice->description,
            'lines' => $invoice->lines->map(fn ($line) => [
                'item' => $line->item->name,
                'code' => $line->item->code,
                'qty' => rtrim(rtrim(number_format((float) $line->qty, 3), '0'), '.'),
                'price' => number_format((float) $line->price, 2),
                'discount' => number_format((float) $line->discount, 2),
                'total' => number_format($line->total(), 2),
            ])->all(),
            'editUrl' => route('invoices.edit', $invoice),
            'hasPrevious' => $index > 0,
            'hasNext' => $index < count($ids) - 1,
        ];
    }

    public function previousInvoice(): void
    {
        $this->moveInvoice(-1);
    }

    public function nextInvoice(): void
    {
        $this->moveInvoice(1);
    }

    public function closeInvoice(): void
    {
        $this->currentInvoice = null;
    }

    public function clearRecent(): void
    {
        session()->forget('sess.'.$this->type);
    }

    private function moveInvoice(int $offset): void
    {
        if (! $this->currentInvoice) {
            return;
        }

        $ids = $this->sessionInvoiceIds();
        $index = array_search($this->currentInvoice['id'], $ids, true);
        $nextIndex = $index === false ? -1 : $index + $offset;

        if (isset($ids[$nextIndex])) {
            $this->viewInvoice($ids[$nextIndex]);
        }
    }

    private function sessionInvoiceIds(): array
    {
        $ids = array_values(array_unique(array_map('intval', session('sess.'.$this->type, []))));

        if (! $ids) {
            return [];
        }

        return Invoice::where('type', $this->type)
            ->whereIn('id', $ids)
            ->orderBy('no')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function ensureInvoiceType(array $data): void
    {
        abort_unless(($data['type'] ?? null) === $this->type, 422);
    }

    private function authorizeInvoice(string $action, ?string $type = null): void
    {
        $type ??= $this->type;
        $resource = in_array($type, ['purchase', 'preturn', 'pdebit'], true) ? 'purchases' : 'sales';
        abort_unless(auth()->user()?->can("{$resource}.{$action}"), 403, 'ليس لديك صلاحية لتنفيذ هذا الإجراء.');
    }

    public function render()
    {
        return view('livewire.invoice-entry');
    }
}
