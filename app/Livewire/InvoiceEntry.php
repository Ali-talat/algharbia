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
        $data = $this->userInvoiceData($data);
        $this->ensureInvoiceType($data);
        $editing = $this->editingInvoice($data);
        $this->authorizeInvoice($editing ? 'edit' : 'create', $editing?->type);
        abort_if($editing && $editing->type !== $this->type, 404);

        return $service->warnings($data, $editing);
    }

    public function store(array $data, InvoiceService $service): array
    {
        $data = $this->userInvoiceData($data);
        $this->ensureInvoiceType($data);
        $this->authorizeInvoice('create');
        abort_if(isset($data['editing']) && $data['editing'] !== '', 422);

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
        $invoice = Invoice::where('type', $this->type)->findOrFail($id);
        $this->authorizeInvoice('view', $invoice->type);
        $this->currentInvoice = ['id' => $invoice->id];
        $this->dispatch('open-document', kind: 'invoice', id: $invoice->id, ids: $this->sessionInvoiceIds());
    }

    public function previousInvoice(): void
    {
        $this->moveInvoice(-1);
        $this->dispatchCurrentSessionInvoice();
    }

    public function nextInvoice(): void
    {
        $this->moveInvoice(1);
        $this->dispatchCurrentSessionInvoice();
    }

    public function closeInvoice(): void
    {
        $this->currentInvoice = null;
    }

    public function clearRecent(): void
    {
        session()->forget('sess.'.$this->type);
    }

    private function dispatchCurrentSessionInvoice(): void
    {
        if (! $this->currentInvoice) {
            return;
        }

        $this->dispatch(
            'open-document',
            kind: 'invoice',
            id: (int) $this->currentInvoice['id'],
            ids: $this->sessionInvoiceIds()
        );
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
            $this->currentInvoice = ['id' => $ids[$nextIndex]];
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

    private function editingInvoice(array $data): ?Invoice
    {
        if (! isset($data['editing']) || $data['editing'] === '') {
            return null;
        }

        $editingId = filter_var($data['editing'], FILTER_VALIDATE_INT);
        abort_unless($editingId && $editingId > 0, 404);

        return Invoice::with('lines')->findOrFail($editingId);
    }

    private function userInvoiceData(array $data): array
    {
        unset($data['_internal'], $data['linked_invoice_id']);

        return $data;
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
