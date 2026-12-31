<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Party;
use App\Models\Treasury;
use App\Models\Voucher;
use App\Services\Support;
use App\Services\VoucherService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class VoucherEntry extends Component
{
    #[Locked]
    public string $type;
    public string $mode = 'party';
    public string $kind = 'party';
    public bool $showAll = false;
    public int $listLimit = 25;
    public string $date;
    public string $partySearch = '';
    public string $partyId = '';
    public string $previousPartyId = '';
    public string $selectedPartySearch = '';
    public ?int $pendingPartyId = null;
    public string $pendingPartySearch = '';
    public bool $showPartyChangeConfirmation = false;
    public string $treasuryId = '';
    public string $category = '';
    public string $amount = '';
    public string $payMethod = 'cash';
    public string $chequeNo = '';
    public string $chequeBank = '';
    public string $chequeDue = '';
    public string $chequeStatus = 'pending';
    public string $description = '';
    public string $search = '';
    public string $statusFilter = 'all';
    public string $filterDateFrom = '';
    public string $filterDateTo = '';
    public string $filterTreasuryId = '';
    public ?int $editingVoucherId = null;
    public bool $showPartyModal = false;
    public bool $partyResultsOpen = false;
    public bool $isChangingStickyTreasury = false;
    public array $newParty = ['name' => '', 'phone' => '', 'address' => ''];
    public ?array $currentVoucher = null;

    public function mount(string $type, string $mode = 'party', bool $showAll = false, ?int $editId = null): void
    {
        abort_unless(in_array($type, ['receipt', 'payment'], true), 404);
        $this->type = $type;
        $this->mode = in_array($mode, ['party', 'expense'], true) ? $mode : 'party';
        $this->kind = $this->mode;
        $this->showAll = $showAll;
        $this->date = \App\Services\BusinessDate::get();
        $this->treasuryId = (string) ($this->stickyTreasury()?->id ?? $this->primaryTreasuryId());

        if ($editId !== null && ! $this->showAll) {
            $this->editVoucher($editId);
        }
    }

    public function loadMore(): void
    {
        $this->listLimit += 25;
    }

    public function updatedSearch(): void
    {
        $this->listLimit = 25;
    }

    public function updatedStatusFilter(): void
    {
        $this->listLimit = 25;
    }

    public function updatedFilterDateFrom(): void
    {
        $this->listLimit = 25;
    }

    public function updatedFilterDateTo(): void
    {
        $this->listLimit = 25;
    }

    public function updatedFilterTreasuryId(): void
    {
        $this->listLimit = 25;
    }

    public function setKind(string $kind): void
    {
        if (! in_array($kind, ['party', 'expense'], true)) {
            return;
        }

        $this->kind = $kind;
        $this->mode = $kind;
        $this->listLimit = 25;
        $this->partyId = '';
        if (! $this->editingVoucherId) {
            $this->previousPartyId = '';
            $this->selectedPartySearch = '';
        } elseif ($kind === 'party' && $this->previousPartyId !== '') {
            $this->partyId = $this->previousPartyId;
            $this->partySearch = $this->selectedPartySearch;
        }
        $this->clearPendingPartyChange();
        if ($kind !== 'party' || ! $this->editingVoucherId) {
            $this->partySearch = '';
        }
        $this->category = '';
        $this->resetValidation();
    }

    public function updatedPartySearch(): void
    {
        $this->partyId = '';
        $this->partyResultsOpen = true;
    }

    public function selectParty(int $partyId): void
    {
        $party = Party::where('active', true)->find($partyId);
        if (! $party) {
            return;
        }

        if ($this->editingVoucherId && $this->previousPartyId !== '' && (string) $party->id !== $this->previousPartyId) {
            $this->partyId = $this->previousPartyId;
            $this->partySearch = $this->selectedPartySearch;
            $this->partyResultsOpen = false;
            $this->pendingPartyId = (int) $party->id;
            $this->pendingPartySearch = $party->label();
            $this->showPartyChangeConfirmation = true;

            return;
        }

        $this->applyParty($party);
    }

    public function confirmPartyChange(): void
    {
        $this->authorizeDocument('edit');
        if (! $this->editingVoucherId || ! $this->pendingPartyId) {
            return;
        }

        $party = Party::where('active', true)->find($this->pendingPartyId);
        if (! $party) {
            $this->clearPendingPartyChange();
            $this->addError('party_id', 'الطرف المحدد لم يعد متاحًا.');

            return;
        }

        $this->applyParty($party);
        $this->clearPendingPartyChange();
    }

    public function cancelPartyChange(): void
    {
        if ($this->previousPartyId !== '') {
            $this->partyId = $this->previousPartyId;
            $this->partySearch = $this->selectedPartySearch;
        }

        $this->clearPendingPartyChange();
    }

    private function applyParty(Party $party): void
    {
        $this->partyId = (string) $party->id;
        $this->previousPartyId = (string) $party->id;
        $this->partySearch = $party->label();
        $this->selectedPartySearch = $party->label();
        $this->partyResultsOpen = false;
    }

    private function clearPendingPartyChange(): void
    {
        $this->pendingPartyId = null;
        $this->pendingPartySearch = '';
        $this->showPartyChangeConfirmation = false;
    }

    public function selectFirstParty(): void
    {
        $party = $this->partyOptions()->first();
        if ($party) {
            $this->selectParty((int) $party->id);
        }
    }

    public function selectTreasury(int $treasuryId): void
    {
        $treasury = Treasury::where('active', true)->find($treasuryId);
        if (! $treasury) {
            return;
        }

        $this->treasuryId = (string) $treasury->id;
    }

    public function pinTreasury(): void
    {
        $this->authorizeStickyTreasuryChange();
        $treasury = Treasury::where('active', true)->find((int) $this->treasuryId);
        if (! $treasury) {
            $this->addError('treasury_id', 'اختر خزينة نشطة لتثبيتها.');

            return;
        }

        session()->put($this->stickyTreasurySessionKey(), (int) $treasury->id);
        $this->treasuryId = (string) $treasury->id;
        $this->isChangingStickyTreasury = false;
        $this->resetValidation('treasury_id');
    }

    public function beginStickyTreasuryChange(): void
    {
        $this->authorizeStickyTreasuryChange();
        if (! $this->stickyTreasury()) {
            return;
        }

        $this->isChangingStickyTreasury = true;
        $this->treasuryId = '';
        $this->resetValidation('treasury_id');
    }

    public function cancelStickyTreasuryChange(): void
    {
        $this->authorizeStickyTreasuryChange();
        $this->isChangingStickyTreasury = false;
        $this->treasuryId = (string) ($this->stickyTreasury()?->id ?? $this->primaryTreasuryId());
        $this->resetValidation('treasury_id');
    }

    public function unpinTreasury(): void
    {
        $this->authorizeStickyTreasuryChange();
        session()->forget($this->stickyTreasurySessionKey());
        $this->isChangingStickyTreasury = false;
    }

    public function addParty(): void
    {
        $this->authorizePermission('parties.create');
        $this->validate([
            'newParty.name' => 'required|string|max:150',
            'newParty.phone' => 'nullable|string|max:40',
            'newParty.address' => 'nullable|string|max:200',
        ]);

        $party = Party::create([
            'name' => trim($this->newParty['name']),
            'phone' => $this->newParty['phone'] ?: null,
            'address' => $this->newParty['address'] ?: null,
            'code' => Support::nextCode('parties'),
        ]);

        $this->selectParty((int) $party->id);
        $this->showPartyModal = false;
        $this->newParty = ['name' => '', 'phone' => '', 'address' => ''];
        $this->dispatch('toast', message: 'تمت إضافة الطرف واختياره.', type: 'success');
    }

    public function store(VoucherService $service): void
    {
        $this->authorizeDocument($this->editingVoucherId ? 'edit' : 'create');
        $treasuryId = $this->treasuryId;
        if (! $this->editingVoucherId) {
            $stickyTreasury = $this->stickyTreasury();
            if ($this->isChangingStickyTreasury) {
                $this->addError('treasury_id', 'ثبّت الخزينة الجديدة أو ألغِ تغييرها أولاً.');

                return;
            }

            $treasuryId = (string) ($stickyTreasury?->id ?? $treasuryId);
            if (! Treasury::where('active', true)->whereKey((int) $treasuryId)->exists()) {
                $this->addError('treasury_id', 'اختر خزينة نشطة.');

                return;
            }
        }

        $data = [
            'type' => $this->type,
            'date' => $this->date,
            'party_id' => $this->kind === 'party' ? (int) $this->partyId : null,
            'category' => $this->kind === 'expense' ? $this->category : null,
            'treasury_id' => (int) $treasuryId,
            'amount' => $this->amount,
            'pay_method' => $this->payMethod,
            'cheque_no' => $this->chequeNo,
            'cheque_bank' => $this->chequeBank,
            'cheque_due' => $this->chequeDue,
            'cheque_status' => $this->chequeStatus,
            'description' => $this->description,
        ];

        try {
            $voucher = $this->editingVoucherId
                ? $service->update(Voucher::where('type', $this->type)->findOrFail($this->editingVoucherId), $data)
                : $service->create($data);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());
            return;
        }

        $wasEditing = $this->editingVoucherId !== null;
        if (! $wasEditing) {
            session()->push('sess.voucher.'.$this->type, $voucher->id);
            $this->resetForm();
        }
        $this->dispatch('toast', message: $wasEditing ? 'تم تعديل السند.' : 'تم حفظ '.$voucher->title().' وترحيله.', type: 'success');
        if (! $wasEditing && $this->kind === 'party') {
            $this->dispatch('focus-voucher-party');
        }
    }

    public function editVoucher(int $id): void
    {
        $this->authorizeDocument('edit');
        $voucher = Voucher::with(['party', 'treasury'])
            ->where('type', $this->type)
            ->where('status', 'posted')
            ->findOrFail($id);
        $kind = $voucher->party_id ? 'party' : 'expense';

        if ($this->showAll) {
            $this->redirect(route('vouchers.index', [
                'type' => $this->type,
                'mode' => $kind,
                'edit' => $voucher->id,
            ]), navigate: true);

            return;
        }

        $this->editingVoucherId = $voucher->id;
        $this->kind = $kind;
        $this->mode = $this->kind;
        $this->date = $voucher->date->toDateString();
        $this->partyId = $voucher->party_id ? (string) $voucher->party_id : '';
        $this->previousPartyId = $this->partyId;
        $this->partySearch = $voucher->party?->label() ?? '';
        $this->selectedPartySearch = $this->partySearch;
        $this->clearPendingPartyChange();
        $this->treasuryId = (string) $voucher->treasury_id;
        $this->category = $voucher->category ?? '';
        $this->amount = (string) $voucher->amount;
        $this->payMethod = $voucher->pay_method;
        $this->chequeNo = $voucher->cheque_no ?? '';
        $this->chequeBank = $voucher->cheque_bank ?? '';
        $this->chequeDue = $voucher->cheque_due?->toDateString() ?? '';
        $this->chequeStatus = $voucher->cheque_status ?? 'pending';
        $this->description = $voucher->description ?? '';
        $this->currentVoucher = null;
        $this->partyResultsOpen = false;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->editingVoucherId = null;
        $this->kind = $this->mode;
        $this->resetForm();
    }

    public function cancelVoucher(int $id, string $reason, VoucherService $service): void
    {
        $voucher = Voucher::findOrFail($id);
        $this->authorizeDocument('delete', $voucher->type);
        $reason = trim($reason);

        try {
            $service->cancel($voucher, $reason);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', message: collect($exception->errors())->flatten()->first() ?? 'تعذر إلغاء السند.', type: 'error');
        }
    }

    public function setChequeStatus(int $id, string $status, VoucherService $service): void
    {
        $voucher = Voucher::findOrFail($id);
        $this->authorizeDocument('edit', $voucher->type);
        try {
            $service->setChequeStatus($voucher, $status);
            $this->dispatch('toast', message: 'تم تحديث حالة الشيك.', type: 'success');
        } catch (ValidationException $exception) {
            $this->dispatch('toast', message: collect($exception->errors())->flatten()->first() ?? 'تعذر تحديث حالة الشيك.', type: 'error');
        }
    }

    public function openVoucher(int $id): void
    {
        $this->authorizeDocument('view');
        $voucher = Voucher::with(['party', 'treasury'])
            ->where('type', $this->type)
            ->find($id);
        if (! $voucher) {
            return;
        }

        $this->setCurrentVoucher($voucher);
    }

    public function previousVoucher(): void
    {
        $this->moveVoucher(-1);
    }

    public function nextVoucher(): void
    {
        $this->moveVoucher(1);
    }

    public function closeVoucher(): void
    {
        $this->currentVoucher = null;
    }

    public function clearRecent(): void
    {
        session()->forget('sess.voucher.'.$this->type);
    }

    private function resetForm(): void
    {
        $this->editingVoucherId = null;
        $this->partySearch = '';
        $this->partyId = '';
        $this->previousPartyId = '';
        $this->selectedPartySearch = '';
        $this->clearPendingPartyChange();
        $this->treasuryId = (string) ($this->stickyTreasury()?->id ?? $this->primaryTreasuryId());
        $this->isChangingStickyTreasury = false;
        $this->category = '';
        $this->amount = '';
        $this->payMethod = 'cash';
        $this->chequeNo = '';
        $this->chequeBank = '';
        $this->chequeDue = '';
        $this->chequeStatus = 'pending';
        $this->description = '';
        $this->date = \App\Services\BusinessDate::get();
        $this->resetValidation();
        $this->dispatch('voucher-date-reset');
    }

    private function authorizeDocument(string $action, ?string $type = null): void
    {
        $resource = ($type ?? $this->type) === 'receipt' ? 'receipts' : 'payments';
        $this->authorizePermission("{$resource}.{$action}");
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission), 403, 'ليس لديك صلاحية لتنفيذ هذا الإجراء.');
    }

    private function moveVoucher(int $offset): void
    {
        if (! $this->currentVoucher) {
            return;
        }

        $ids = $this->voucherIds();
        $index = array_search((int) $this->currentVoucher['id'], $ids, true);
        $target = $index === false ? -1 : $index + $offset;
        $voucher = isset($ids[$target]) ? Voucher::with(['party', 'treasury'])->find($ids[$target]) : null;
        if ($voucher) {
            $this->setCurrentVoucher($voucher);
        }
    }

    private function setCurrentVoucher(Voucher $voucher): void
    {
        $ids = $this->voucherIds();
        $index = array_search($voucher->id, $ids, true);
        $voucher->loadMissing('creator');
        $lastEdit = ActivityLog::with('user')
            ->where('loggable_type', $voucher->getMorphClass())
            ->where('loggable_id', $voucher->id)
            ->where('action', 'تعديل')
            ->latest('id')
            ->first();

        $this->currentVoucher = [
            'id' => $voucher->id,
            'no' => $voucher->no,
            'title' => $voucher->title(),
            'date' => $voucher->date->format('d/m/Y'),
            'partyLabel' => $voucher->party_id ? 'الطرف' : 'التصنيف',
            'party' => $voucher->party?->name ?? $voucher->category ?? '—',
            'treasury' => $voucher->treasury?->name ?? '—',
            'creator' => $voucher->creator?->name ?? 'غير معروف',
            'createdAt' => $voucher->created_at?->format('d/m/Y H:i') ?? '—',
            'editor' => $lastEdit?->user?->name,
            'editedAt' => $lastEdit?->created_at?->format('d/m/Y H:i'),
            'amount' => number_format((float) $voucher->amount, 2),
            'payMethod' => $voucher->pay_method === 'check' ? 'شيك' : 'نقدي',
            'chequeNo' => $voucher->cheque_no,
            'chequeBank' => $voucher->cheque_bank,
            'chequeDue' => $voucher->cheque_due?->format('d/m/Y'),
            'chequeStatus' => $voucher->cheque_status ? (Voucher::CHEQUE[$voucher->cheque_status] ?? $voucher->cheque_status) : null,
            'description' => $voucher->description,
            'status' => $voucher->status,
            'hasPrevious' => $index !== false && $index > 0,
            'hasNext' => $index !== false && $index < count($ids) - 1,
        ];
    }

    private function partyOptions()
    {
        $query = Party::where('active', true);
        $search = trim($this->partySearch);
        if ($search !== '') {
            if (preg_match('/^\d{1,3}$/', $search)) {
                $query->where('code', $search);
            } else {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%');
                });
            }
        }

        return $query->orderByRaw('CAST(code AS UNSIGNED)')
            ->limit(20)
            ->get();
    }

    private function treasuryOptions()
    {
        return Treasury::where('active', true)
            ->orderByRaw('CAST(code AS UNSIGNED)')
            ->get();
    }

    private function primaryTreasuryId(): string
    {
        return (string) (Treasury::where('active', true)->where('code', '1')->value('id') ?? '');
    }

    private function stickyTreasurySessionKey(): string
    {
        abort_unless(auth()->id() !== null, 403);

        return 'voucher_sticky_treasury_user_'.auth()->id();
    }

    private function stickyTreasury(): ?Treasury
    {
        $key = $this->stickyTreasurySessionKey();
        $treasuryId = session()->get($key);
        if ($treasuryId === null) {
            return null;
        }

        $treasury = is_numeric($treasuryId)
            ? Treasury::where('active', true)->find((int) $treasuryId)
            : null;
        if (! $treasury) {
            session()->forget($key);
        }

        return $treasury;
    }

    private function authorizeStickyTreasuryChange(): void
    {
        $this->authorizeDocument('create');
        abort_if($this->showAll || $this->editingVoucherId !== null, 403);
    }

    private function voucherIds(): array
    {
        if ($this->showAll) {
            return $this->filteredVoucherQuery()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $ids = array_values(array_unique(array_map(
            'intval',
            session('sess.voucher.'.$this->type, [])
        )));

        if (! $ids) {
            return Voucher::where('type', $this->type)
                ->orderBy('no')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return Voucher::where('type', $this->type)
            ->whereIn('id', $ids)
            ->orderBy('no')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function filteredVoucherQuery()
    {
        $query = Voucher::with(['party', 'treasury'])
            ->where('type', $this->type);

        if ($this->kind === 'party') {
            $query->whereNotNull('party_id');
        } elseif ($this->kind === 'expense') {
            $query->whereNull('party_id')->whereNotNull('category');
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if (trim($this->filterDateFrom) !== '') {
            $query->whereDate('date', '>=', trim($this->filterDateFrom));
        }

        if (trim($this->filterDateTo) !== '') {
            $query->whereDate('date', '<=', trim($this->filterDateTo));
        }

        if (trim($this->filterTreasuryId) !== '') {
            $query->where('treasury_id', (int) $this->filterTreasuryId);
        }

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('no', 'like', '%'.$search.'%')
                    ->orWhere('category', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhere('cheque_no', 'like', '%'.$search.'%')
                    ->orWhere('cheque_bank', 'like', '%'.$search.'%')
                    ->orWhere('amount', 'like', '%'.$search.'%')
                    ->orWhereHas('party', fn ($party) => $party->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'))
                    ->orWhereHas('treasury', fn ($treasury) => $treasury->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'));
            });
        }

        return $query->orderByDesc('date')->orderByDesc('no');
    }

    public function render()
    {
        $stickyTreasury = $this->stickyTreasury();
        if (! $stickyTreasury) {
            $this->isChangingStickyTreasury = false;
        } elseif (! $this->showAll && ! $this->editingVoucherId && ! $this->isChangingStickyTreasury) {
            $this->treasuryId = (string) $stickyTreasury->id;
        }

        $ids = array_values(array_unique(array_map('intval', session('sess.voucher.'.$this->type, []))));
        $recent = $ids
            ? Voucher::with(['party', 'treasury'])->whereIn('id', $ids)->orderBy('no')->get()
            : collect();
        $voucherQuery = $this->filteredVoucherQuery();
        $totalVouchers = $this->showAll ? (clone $voucherQuery)->count() : 0;
        $list = $this->showAll
            ? $voucherQuery->limit($this->listLimit)->get()
            : collect();

        return view('livewire.voucher-entry', [
            'parties' => $this->partyOptions(),
            'treasuries' => $this->treasuryOptions(),
            'stickyTreasury' => $stickyTreasury,
            'isTreasuryLocked' => $stickyTreasury !== null && ! $this->isChangingStickyTreasury && ! $this->editingVoucherId,
            'filterTreasuries' => Treasury::where('active', true)->orderByRaw('CAST(code AS UNSIGNED)')->get(),
            'recent' => $recent,
            'list' => $list,
            'totalVouchers' => $totalVouchers,
            'receiptCategories' => Voucher::RECEIPT_CATEGORIES,
            'paymentCategories' => Voucher::PAYMENT_CATEGORIES,
        ]);
    }
}
