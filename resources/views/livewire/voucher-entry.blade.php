<div data-voucher-entry
    x-on:focus-voucher-party.window="$nextTick(() => $el.querySelector('[data-voucher-party-search]')?.focus())"
    x-on:voucher-date-reset.window="$nextTick(() => window.syncDateFields?.($el))">
    @if(!$showAll)
    <form wire:submit="store" class="card voucher-entry-card" id="voucher-form">
        <div class="voucher-form-toolbar">
            <div class="voucher-kind-tabs" role="tablist" aria-label="نوع السند">
                <button type="button" class="btn sm {{ $kind === 'party' ? '' : 'light' }}" wire:click="setKind('party')">
                    {{ $type === 'receipt' ? 'قبض من عميل أو مورد' : 'صرف لمورد أو عميل' }}
                </button>
                <button type="button" class="btn sm {{ $kind === 'expense' ? '' : 'light' }}" wire:click="setKind('expense')">
                    {{ $type === 'receipt' ? 'قبض إيرادات أخرى' : 'صرف مصروفات' }}
                </button>
            </div>
            <label class="voucher-date" aria-label="التاريخ">
                <x-date-input name="date" :value="$date" wire:model="date" data-voucher-date required />
            </label>
        </div>

        <div class="voucher-form-grid">
            @if($kind === 'party')
                <label class="voucher-field">
                    <span class="voucher-field-label">{{ $type === 'receipt' ? 'العميل / المورد' : 'المورد / العميل' }}</span>
                    <div class="voucher-field-control">
                    <div class="party-picker">
                        <div class="party-combobox"
                            x-on:click.outside="if ($wire.partyResultsOpen) $wire.set('partyResultsOpen', false)"
                            x-on:keydown.tab="$wire.set('partyResultsOpen', false)">
                            <input type="search" data-voucher-party-search wire:model.live.debounce.150ms="partySearch" wire:focus="$set('partyResultsOpen', true)" wire:keydown.enter.prevent="selectFirstParty" wire:keydown.escape="$set('partyResultsOpen', false)" role="combobox" aria-autocomplete="list" aria-expanded="{{ $partyResultsOpen ? 'true' : 'false' }}" placeholder="ابحث باسم العميل أو المورد أو الكود" autocomplete="off">
                            @if($partyResultsOpen && strlen(trim($partySearch)) > 0)
                                <div class="party-options" role="listbox">
                                    @forelse($parties as $party)
                                        <button type="button" class="party-option" role="option" wire:mousedown.prevent="selectParty({{ $party->id }})">
                                            <span class="party-name">{{ $party->name }}</span>
                                            <span class="party-code">{{ $party->code }}</span>
                                        </button>
                                    @empty
                                        <div class="party-options-empty">لا توجد نتائج مطابقة</div>
                                    @endforelse
                                </div>
                            @endif
                        </div>
                        <input type="hidden" wire:model="partyId">
                        <button type="button" class="party-add-button" aria-label="إضافة عميل أو مورد جديد" title="إضافة عميل أو مورد جديد" wire:click="$set('showPartyModal', true)">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="4"></circle><path d="M3 21v-2a6 6 0 0 1 12 0v2M19 8v6m-3-3h6"></path></svg>
                        </button>
                    </div>
                    </div>
                    @error('party_id') <span class="voucher-field-error">{{ $message }}</span> @enderror
                </label>
            @else
                <label class="voucher-field">
                    <span class="voucher-field-label">{{ $type === 'receipt' ? 'تصنيف الإيراد' : 'بند المصروف' }}</span>
                    <div class="voucher-field-control">
                    <select wire:model="category" required>
                        <option value="">— اختر التصنيف —</option>
                        @foreach($type === 'receipt' ? $receiptCategories : $paymentCategories as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                    </div>
                    @error('category') <span class="voucher-field-error">{{ $message }}</span> @enderror
                </label>
            @endif

            <label class="voucher-field voucher-treasury-field">
                <span class="voucher-field-label">{{ $type === 'receipt' ? 'الخزينة المستلِمة' : 'الخزينة الدافعة' }}</span>
                <div class="voucher-field-control">
                <div class="party-picker voucher-picker-single treasury-dropdown" wire:click.outside="closeTreasuryPicker">
                    <button type="button" class="treasury-dropdown-trigger" wire:click="toggleTreasuryPicker" wire:keydown.down.prevent="moveTreasurySelection(1)" wire:keydown.up.prevent="moveTreasurySelection(-1)" wire:keydown.enter.prevent="handleTreasuryTriggerEnter" wire:keydown.escape="closeTreasuryPicker" aria-haspopup="listbox" aria-controls="treasury-picker-options" aria-expanded="{{ $treasuryResultsOpen ? 'true' : 'false' }}">
                        <span class="{{ $selectedTreasuryLabel ? '' : 'treasury-placeholder' }}">{{ $selectedTreasuryLabel ?: 'اختر الخزينة' }}</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"></path></svg>
                    </button>
                    @if($treasuryResultsOpen)
                        @php($activeTreasury = $treasuries->values()->get($activeTreasuryIndex))
                        <div class="treasury-dropdown-panel">
                            <input type="search" wire:model.live.debounce.150ms="treasurySearch" wire:keydown.down.prevent="moveTreasurySelection(1)" wire:keydown.up.prevent="moveTreasurySelection(-1)" wire:keydown.enter.prevent="selectActiveTreasury" wire:keydown.escape="closeTreasuryPicker" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="treasury-picker-options" aria-activedescendant="{{ $activeTreasury ? 'treasury-option-'.$activeTreasury->id : '' }}" placeholder="اكتب اسم الخزينة أو الكود" autocomplete="off">
                            <div id="treasury-picker-options" class="treasury-dropdown-options" role="listbox">
                            @forelse($treasuries as $treasury)
                                <button id="treasury-option-{{ $treasury->id }}" type="button" class="party-option {{ $activeTreasuryIndex === $loop->index ? 'active' : '' }}" role="option" aria-selected="{{ $activeTreasuryIndex === $loop->index ? 'true' : 'false' }}" wire:key="treasury-option-{{ $treasury->id }}" wire:mousedown.prevent="selectTreasury({{ $treasury->id }})">
                                    <span class="party-name">{{ $treasury->name }}</span>
                                    <span class="party-code">{{ $treasury->code }}</span>
                                </button>
                            @empty
                                <div class="party-options-empty">لا توجد نتائج مطابقة</div>
                            @endforelse
                            </div>
                        </div>
                    @endif
                </div>
                <input type="hidden" wire:model="treasuryId">
                </div>
                @error('treasury_id') <span class="voucher-field-error">{{ $message }}</span> @enderror
            </label>

            <label class="voucher-field"><span class="voucher-field-label">المبلغ</span>
                <div class="voucher-field-control">
                <input type="number" step="0.01" min="0.01" wire:model="amount" required>
                </div>
                @error('amount') <span class="voucher-field-error">{{ $message }}</span> @enderror
            </label>

            <label class="voucher-field"><span class="voucher-field-label">طريقة الدفع</span>
                <div class="voucher-field-control">
                <select wire:model.live="payMethod">
                    <option value="cash">نقدي</option>
                    <option value="check">شيك</option>
                </select>
                </div>
                @error('pay_method') <span class="voucher-field-error">{{ $message }}</span> @enderror
            </label>
        </div>

        @if($payMethod === 'check')
            <div class="voucher-cheque-grid">
                <label>رقم الشيك
                    <input wire:model="chequeNo" required>
                    @error('cheque_no') <span class="voucher-field-error">{{ $message }}</span> @enderror
                </label>
                <label>البنك
                    <input wire:model="chequeBank">
                </label>
                <label>حالة الشيك
                    <select wire:model="chequeStatus">
                        @foreach(\App\Models\Voucher::CHEQUE as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>تاريخ الاستحقاق
                    <x-date-input name="cheque_due" :value="$chequeDue" wire:model="chequeDue" required />
                    @error('cheque_due') <span class="voucher-field-error">{{ $message }}</span> @enderror
                </label>
            </div>
        @endif

        <label class="voucher-description">البيان
            <textarea rows="2" wire:model="description" @if($kind === 'expense' && $type === 'receipt') required @else placeholder="وصف اختياري للسند" @endif></textarea>
            @error('description') <span class="voucher-field-error">{{ $message }}</span> @enderror
        </label>

        <div class="voucher-form-actions">
            @if($editingVoucherId)
                <button type="button" class="btn light" wire:click="cancelEdit">إلغاء التعديل</button>
            @endif
            <button type="submit" class="btn voucher-save-button" wire:loading.attr="disabled" wire:target="store">
                {{ $editingVoucherId ? 'حفظ التعديلات' : 'حفظ المستند' }}
            </button>
        </div>
    </form>

    @if($showPartyChangeConfirmation)
        <div class="quick-party-backdrop">
            <section class="quick-party-modal" role="dialog" aria-modal="true" aria-labelledby="party-change-title">
                <div class="quick-party-header">
                    <div><p>تأكيد تغيير الطرف</p><h3 id="party-change-title">هل تريد تغيير الطرف المرتبط بهذا السند؟</h3></div>
                </div>
                <p>{{ $pendingPartySearch }}</p>
                <div class="voucher-form-actions">
                    <button type="button" class="btn light" wire:click="cancelPartyChange">إلغاء</button>
                    <button type="button" class="btn voucher-save-button" wire:click="confirmPartyChange">تأكيد التغيير</button>
                </div>
            </section>
        </div>
    @endif

    @if($showPartyModal)
        <div class="quick-party-backdrop">
            <section class="quick-party-modal" role="dialog" aria-modal="true" aria-labelledby="quick-party-title">
                <div class="quick-party-header">
                    <div><p>طرف محاسبي جديد</p><h3 id="quick-party-title">إضافة عميل أو مورد</h3></div>
                    <button type="button" class="btn light sm" wire:click="$set('showPartyModal', false)">إغلاق ✕</button>
                </div>
                <form wire:submit="addParty">
                    <div class="quick-party-grid">
                        <label>الاسم<input wire:model="newParty.name" required maxlength="150"></label>
                        <label>الهاتف<input wire:model="newParty.phone" maxlength="40"></label>
                        <label class="quick-party-address">العنوان<input wire:model="newParty.address" maxlength="200"></label>
                    </div>
                    <button type="submit" class="btn" wire:loading.attr="disabled">حفظ واختيار الطرف</button>
                </form>
            </section>
        </div>
    @endif

    <div class="top" style="margin-top:20px">
        <h2>السندات المسجَّلة في هذه الجلسة <span class="recent-count">{{ $recent->count() }}</span></h2>
        @if($recent->isNotEmpty())
            <button type="button" class="btn light sm" wire:click="clearRecent">مسح القائمة</button>
        @endif
    </div>
    <div class="card recent-invoices-card">
        <table>
            <thead><tr><th>الرقم</th><th>التاريخ</th><th>الجهة / البند</th><th>الخزينة</th><th class="n">المبلغ</th><th>الحالة</th></tr></thead>
            <tbody>
                @forelse($recent as $voucher)
                    <tr class="clickrow" x-data="{ openTimer: null }" x-on:click="clearTimeout(openTimer); openTimer = setTimeout(() => { if (!window.getSelection()?.toString()) $wire.openVoucher({{ $voucher->id }}); }, 400)" x-on:keydown.enter.prevent="$wire.openVoucher({{ $voucher->id }})" tabindex="0" wire:key="recent-{{ $voucher->id }}">
                        <td>{{ $voucher->no }}</td><td>{{ $voucher->date->format('d/m/Y') }}</td>
                        <td>{{ $voucher->party->name ?? $voucher->category }}</td><td>{{ $voucher->treasury->name }}</td>
                        <td class="n">{{ number_format((float) $voucher->amount, 2) }}</td>
                        <td><span class="badge {{ $voucher->status === 'cancelled' ? 'off' : '' }}">{{ $voucher->status === 'cancelled' ? 'ملغى' : 'مرحّل' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--mut)">لا توجد سندات مسجلة في هذه الجلسة</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @else
        <div class="top">
            <h2>{{ $type === 'receipt' ? 'عرض سندات القبض' : 'عرض سندات الصرف' }}</h2>
            <a class="btn" href="{{ route('vouchers.index', ['type' => $type, 'mode' => $kind]) }}#voucher-form">+ إضافة سند {{ $type === 'receipt' ? 'قبض' : 'صرف' }} جديد</a>
        </div>
        <div class="card voucher-list-toolbar">
            <div class="voucher-list-primary-row">
                <div class="voucher-kind-tabs voucher-list-kind-tabs">
                    <button type="button" class="btn {{ $kind === 'party' ? '' : 'light' }}" wire:click="setKind('party')">
                        {{ $type === 'receipt' ? 'من عميل أو مورد' : 'لمورد أو عميل' }}
                    </button>
                    <button type="button" class="btn {{ $kind === 'expense' ? '' : 'light' }}" wire:click="setKind('expense')">
                        {{ $type === 'receipt' ? 'إيرادات أخرى' : 'مصروفات' }}
                    </button>
                </div>
                <div class="app-select voucher-status-filter" x-data="appSelect(@js([['value' => 'all', 'label' => 'كل الحالات'], ['value' => 'draft', 'label' => 'مسودة'], ['value' => 'posted', 'label' => 'مرحّل'], ['value' => 'cancelled', 'label' => 'ملغى']]), @js($statusFilter), 'statusFilter')" @click.outside="close()" @keydown.escape.window="close()">
                    <button type="button" class="app-select-trigger" @click="toggle()" @keydown.down.prevent="openList(1)" @keydown.up.prevent="openList(-1)" @keydown.enter.prevent="open ? selectActive() : openList(1)" @keydown.escape.stop.prevent="close()" :aria-expanded="open ? 'true' : 'false'" aria-haspopup="listbox">
                        <span x-text="selectedLabel"></span>
                        <svg class="app-select-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"></path></svg>
                    </button>
                    <div class="app-select-panel" x-show="open" x-cloak role="listbox">
                        <template x-for="(option, index) in options" :key="option.value">
                            <button type="button" class="app-select-option" :class="{active: index === activeIndex || option.value === value}" role="option" :aria-selected="option.value === value" @mouseenter="activeIndex = index" @click="selectOption(option)">
                                <span x-text="option.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
            <div class="voucher-list-secondary-row">
                <label class="voucher-list-filter">من تاريخ
                    <x-date-input name="filter_date_from" :value="$filterDateFrom" wire:model.live="filterDateFrom" />
                </label>
                <label class="voucher-list-filter">إلى تاريخ
                    <x-date-input name="filter_date_to" :value="$filterDateTo" wire:model.live="filterDateTo" />
                </label>
                <label class="voucher-list-filter voucher-treasury-list-filter">الخزينة
                    <div class="app-select voucher-treasury-select" x-data="appSelect([{value: '', label: 'كل الخزائن'}@foreach($filterTreasuries as $treasury), {value: @js((string) $treasury->id), label: @js($treasury->name)}@endforeach], @js($filterTreasuryId), 'filterTreasuryId')" @click.outside="close()" @keydown.escape.window="close()">
                        <button type="button" class="app-select-trigger" @click="toggle()" @keydown.down.prevent="openList(1)" @keydown.up.prevent="openList(-1)" @keydown.enter.prevent="open ? selectActive() : openList(1)" @keydown.escape.stop.prevent="close()" :aria-expanded="open ? 'true' : 'false'" aria-haspopup="listbox">
                            <span x-text="selectedLabel"></span>
                            <svg class="app-select-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"></path></svg>
                        </button>
                        <div class="app-select-panel" x-show="open" x-cloak role="listbox">
                            <template x-for="(option, index) in options" :key="option.value">
                                <button type="button" class="app-select-option" :class="{active: index === activeIndex || option.value === value}" role="option" :aria-selected="option.value === value" @mouseenter="activeIndex = index" @click="selectOption(option)">
                                    <span x-text="option.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </label>
            </div>
        </div>
        <div class="card">
            <table>
                <thead>
                    <tr><th>الرقم</th><th>التاريخ</th><th>الجهة / التصنيف</th><th>نوع السند</th><th>الخزينة</th><th class="n">المبلغ</th><th>الدفع</th><th>الحالة</th></tr>
                </thead>
                <tbody>
                    @forelse($list as $voucher)
                        <tr class="clickrow" x-data="{ openTimer: null }" x-on:click="clearTimeout(openTimer); openTimer = setTimeout(() => { if (!window.getSelection()?.toString()) $wire.openVoucher({{ $voucher->id }}); }, 400)" x-on:keydown.enter.prevent="$wire.openVoucher({{ $voucher->id }})" tabindex="0" wire:key="voucher-{{ $voucher->id }}">
                            <td>{{ $voucher->no }}</td>
                            <td>{{ $voucher->date->format('d/m/Y') }}</td>
                            <td>{{ $voucher->party->name ?? $voucher->category }}</td>
                            <td>{{ $voucher->party_id ? ($type === 'receipt' ? 'قبض من عميل / مورد' : 'صرف لمورد / عميل') : ($type === 'receipt' ? 'قبض إيرادات أخرى' : 'صرف مصروفات') }}</td>
                            <td>{{ $voucher->treasury->name }}</td>
                            <td class="n">{{ number_format((float) $voucher->amount, 2) }}</td>
                            <td>{{ $voucher->pay_method === 'check' ? 'شيك — '.(\App\Models\Voucher::CHEQUE[$voucher->cheque_status] ?? '—') : 'نقدي' }}</td>
                            <td><span class="badge {{ $voucher->status === 'cancelled' ? 'off' : '' }}">{{ $voucher->status === 'cancelled' ? 'ملغى' : ($voucher->status === 'draft' ? 'مسودة' : 'مرحّل') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align:center;color:var(--mut)">لا توجد سندات مطابقة</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="voucher-load-more">
            <span>عرض {{ $list->count() }} من {{ $totalVouchers }} سند</span>
            @if($list->count() < $totalVouchers)
                <button type="button" class="btn light" wire:click="loadMore" wire:loading.attr="disabled">عرض المزيد</button>
            @endif
        </div>
    @endif

    @if($currentVoucher)
        <div role="presentation" wire:click="closeVoucher" wire:keydown.up.window.prevent="previousVoucher" wire:keydown.down.window.prevent="nextVoucher" style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1000;display:grid;place-items:center;padding:20px">
            <section role="dialog" aria-modal="true" aria-labelledby="voucher-viewer-title" wire:click.stop style="background:#fff;border-radius:14px;width:min(900px,100%);max-height:90vh;overflow:auto;padding:20px;box-shadow:0 20px 60px rgba(0,0,0,.25)">
                <div class="top">
                    <h2 id="voucher-viewer-title">{{ $currentVoucher['title'] }} @if($currentVoucher['status'] === 'cancelled')<span class="badge off">ملغى</span>@endif</h2>
                    <button type="button" class="btn light" wire:click="closeVoucher">إغلاق ✕</button>
                </div>
                <div class="cards">
                    <div><b>التاريخ</b>{{ $currentVoucher['date'] }}</div>
                    <div><b>{{ $currentVoucher['partyLabel'] }}</b>{{ $currentVoucher['party'] }}</div>
                    <div><b>الخزينة</b>{{ $currentVoucher['treasury'] }}</div>
                    <div><b>المبلغ</b>{{ $currentVoucher['amount'] }}</div>
                    <div><b>طريقة الدفع</b>{{ $currentVoucher['payMethod'] }}</div>
                    @if($currentVoucher['payMethod'] === 'شيك')
                        <div><b>رقم الشيك</b>{{ $currentVoucher['chequeNo'] ?? '—' }}</div>
                        <div><b>البنك</b>{{ $currentVoucher['chequeBank'] ?? '—' }}</div>
                        <div><b>تاريخ الاستحقاق</b>{{ $currentVoucher['chequeDue'] ?? '—' }}</div>
                        <div><b>حالة الشيك</b>{{ $currentVoucher['chequeStatus'] ?? '—' }}</div>
                    @endif
                    @if($currentVoucher['description'])<div><b>البيان</b>{{ $currentVoucher['description'] }}</div>@endif
                </div>
                <div class="voucher-audit-box">
                    <h3>بيانات الإضافة والتعديل</h3>
                    <div class="cards">
                        <div>
                            <b>أضيف بواسطة</b>{{ $currentVoucher['creator'] }}
                            <small class="voucher-audit-date">تاريخ الإضافة: {{ $currentVoucher['createdAt'] }}</small>
                        </div>
                        <div>
                            <b>آخر تعديل بواسطة</b>{{ $currentVoucher['editor'] ?? 'لم يتم تعديل السند' }}
                            <small class="voucher-audit-date">تاريخ آخر تعديل: {{ $currentVoucher['editedAt'] ?? '—' }}</small>
                        </div>
                    </div>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
                    <button type="button" class="btn light" wire:click="previousVoucher" @disabled(!$currentVoucher['hasPrevious']) wire:loading.attr="disabled">◀ السابق</button>
                    @if($currentVoucher['status'] === 'posted' && auth()->user()->can($type === 'receipt' ? 'receipts.edit' : 'payments.edit'))
                        <button type="button" class="btn" wire:click="editVoucher({{ $currentVoucher['id'] }})">تعديل السند</button>
                    @endif
                    <button type="button" class="btn light" wire:click="nextVoucher" @disabled(!$currentVoucher['hasNext']) wire:loading.attr="disabled">التالي ▶</button>
                </div>
            </section>
        </div>
    @endif
</div>

@push('scripts')
<script>
(() => {
  const registerAppSelect = () => {
    if (!window.Alpine || typeof window.Alpine.data !== 'function' || window.__appSelectRegistered) return;
    window.Alpine.data('appSelect', (options, value, field) => ({
      open: false,
      activeIndex: -1,
      options,
      value,
      field,
      get selectedLabel() {
        return this.options.find(option => String(option.value) === String(this.value))?.label
          || this.options[0]?.label
          || '';
      },
      toggle() {
        this.open = !this.open;
        if (this.open) this.openList(0);
      },
      openList(direction) {
        if (!this.options.length) return;
        this.open = true;
        if (direction === 0) {
          const selectedIndex = this.options.findIndex(option => String(option.value) === String(this.value));
          this.activeIndex = selectedIndex >= 0 ? selectedIndex : 0;
          return;
        }
        this.activeIndex = this.activeIndex < 0
          ? (direction > 0 ? 0 : this.options.length - 1)
          : (this.activeIndex + direction + this.options.length) % this.options.length;
      },
      selectActive() {
        if (this.activeIndex >= 0 && this.options[this.activeIndex]) {
          this.selectOption(this.options[this.activeIndex]);
        }
      },
      selectOption(option) {
        this.value = option.value;
        this.open = false;
        this.activeIndex = -1;
        this.$wire.$set(this.field, String(option.value));
      },
      close() {
        this.open = false;
        this.activeIndex = -1;
      },
    }));
    window.__appSelectRegistered = true;
  };

  registerAppSelect();
  document.addEventListener('alpine:init', registerAppSelect);
  document.addEventListener('livewire:navigated', registerAppSelect);
})();
</script>
@endpush
