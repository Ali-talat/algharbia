@extends('layouts.app')
@section('content')
@php
 $T = \App\Models\Invoice::TYPES; $note = in_array($type,['pdebit','scredit']); $edit = (bool)$invoice;
 $blank = ['item_id'=>'','item_code'=>'','item_name'=>'','qty'=>'','price'=>'','discount'=>0,'item_results_open'=>false,'item_active_index'=>-1];
 $map = fn($ls)=>$ls->map(fn($l)=>['item_id'=>$l->item_id,'item_code'=>(string)$l->item->code,'item_name'=>$l->item->name,'qty'=>(float)$l->qty,'price'=>(float)$l->price,'discount'=>(float)$l->discount,'item_results_open'=>false,'item_active_index'=>-1])->values()->all();
 $rows = $edit && !$note
     ? array_values($map($invoice->lines))
     : [$blank];
 if (! $edit) {
     $rows = [$blank];
 }
 $child = $edit ? $invoice->children->where('status','posted')->first() : null;
 $recent = $recent ?? collect();
 $partySearch = old('party_search', $edit ? $invoice->party->label() : '');
 $salePartySearch = $child ? $child->party->label() : '';
 $treasuryId = (string) old('treasury_id', $invoice->treasury_id ?? '');
 $selectedTreasury = $treasuries->firstWhere('id', (int) $treasuryId);
 $treasuryId = $selectedTreasury ? (string) $selectedTreasury->id : '';
 $treasurySearch = $selectedTreasury ? $selectedTreasury->name.' — '.$selectedTreasury->code : '';
 $cfg = ['editing'=>$edit,'type'=>$type,'wh'=>old('warehouse_id', $invoice->warehouse_id ?? $defaultWarehouseId ?? ''),'warehouseDefault'=>$defaultWarehouseId ?? '','pay'=>old('payment_type',$invoice->payment_type ?? 'credit'),'paid'=>(float)($invoice->paid_amount ?? 0),
   'rows'=>$rows,'items'=>$items->map(fn($it)=>['id'=>$it->id,'code'=>(string)$it->code,'name'=>$it->name,'unit'=>$it->unit])->values(),'parties'=>$parties->map(fn($p)=>['id'=>$p->id,'code'=>(string)$p->code,'name'=>$p->name,'label'=>$p->label()])->values(),'partyId'=>(int)($invoice->party_id ?? old('party_id',0)),'recent'=>$recent->map(fn($r)=>['id'=>$r->id,'no'=>$r->no,'date'=>$r->date->format('d/m/Y'),'party'=>$r->party->name,'total'=>number_format($r->total(),2),'status'=>$r->status,'url'=>route('invoices.show',$r)])->values(),'disc'=>(float)($invoice->discount ?? 0),'tradeIds'=>$warehouses->where('is_trade',true)->pluck('id')->values(),
   'partySearch'=>$partySearch,'partyStoreUrl'=>route('parties.quick-store'),'csrf'=>csrf_token(),
   'treasuryId'=>$treasuryId,'treasurySearch'=>$treasurySearch,'treasuries'=>$treasuries->map(fn($t)=>['id'=>$t->id,'name'=>$t->name,'code'=>(string)$t->code,'balance'=>number_format((float)$t->bal,2)])->values(),
   'saleParty'=>$child->party_id ?? '','salePartySearch'=>$salePartySearch,'saleRows'=>$child ? $map($child->lines) : [$blank],'saleCustom'=>(bool)$child,'treasuryBal'=>$treasuries->pluck('bal','id')];
@endphp
<div class="top invoice-page-heading invoice-page-heading--{{ $side }}"><h2>{{ $edit ? 'تعديل' : 'إضافة' }} {{ $T[$type]['one'] }} @if($edit)رقم {{ $invoice->no }}@endif</h2>
<div>@if($edit)@isset($prev)<a class="btn light sm" href="{{ route('invoices.edit',$prev) }}">◀ السابقة ({{ $prev->no }})</a>@endisset @isset($next)<a class="btn light sm" href="{{ route('invoices.edit',$next) }}">التالية ({{ $next->no }}) ▶</a>@endisset @endif
<a class="btn light" href="{{ route('invoices.index',$side) }}?type={{ $type }}">القائمة</a></div></div>
@if(session('last'))<div class="flash">آخر مستند محفوظ: <a href="{{ route('invoices.show',session('last')) }}">اضغط للمراجعة</a></div>@endif
<div x-data="invForm(@js($cfg))">
@livewire('invoice-entry', ['type' => $type])
<form method="post" class="invoice-form invoice-form--{{ $side }}" action="{{ $edit ? route('invoices.update',$invoice) : route('invoices.store') }}" @submit.prevent="submit($event)">
@csrf @if($edit)@method('PUT')<input type="hidden" name="editing" value="{{ $invoice->id }}">@endif
<input type="hidden" name="type" value="{{ $type }}">
<div class="card invoice-header-card"><div class="grid invoice-header-grid">
 <label>{{ $side==='sales'?'العميل':'المورد'}}
  <div class="party-combobox invoice-party-picker" @click.outside="partyResultsOpen=false">
   <input type="search" name="party_search" x-model="partySearch" @input="searchParties()" @keydown.enter.prevent="selectPartyOnEnter()" @keydown.arrow-down.prevent="movePartySelection(1)" @keydown.arrow-up.prevent="movePartySelection(-1)" @keydown.escape="partyResultsOpen=false" role="combobox" aria-autocomplete="list" :aria-expanded="partyResultsOpen ? 'true' : 'false'" aria-controls="invoice-party-options" placeholder="ابحث بالاسم أو الكود" autocomplete="off" required>
   <input type="hidden" name="party_id" :value="partyId">
   <div id="invoice-party-options" class="party-options" x-show="partyResultsOpen" x-cloak role="listbox">
    <template x-for="(party, index) in filteredParties" :key="'invoice-party-'+party.id">
     <button type="button" class="party-option" :class="{active: activePartyIndex === index}" role="option" :aria-selected="activePartyIndex === index" @mousedown.prevent="selectParty(party, true); partyResultsOpen=false">
      <span class="party-name" x-text="party.name"></span><span class="party-code" x-text="party.code"></span>
     </button>
    </template>
    <div class="party-options-empty" x-show="filteredParties.length === 0">لا توجد نتائج مطابقة</div>
   </div>
  </div>
 </label>
 @unless($note)<label>المخزن<select name="warehouse_id" x-model="wh" required><option value="">— اختر —</option>@foreach($warehouses as $w)<option value="{{ $w->id }}" @selected((string)($cfg['wh'] ?? '') === (string)$w->id)>{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></label>@endunless
 <label>التاريخ
   <x-date-input name="date" :value="old('date', $edit ? $invoice->date->toDateString() : \App\Services\BusinessDate::get())" required />
 </label>
 @unless($note)<div class="invoice-party-add-action">
     <button type="button" class="btn light" aria-label="إضافة {{ $side==='sales'?'عميل':'مورد' }} جديد" title="إضافة {{ $side==='sales'?'عميل':'مورد' }} جديد" @click="showPartyModal=true; partyError=''">
         <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="4"></circle><path d="M3 21v-2a6 6 0 0 1 12 0v2M19 8v6m-3-3h6"></path></svg>
     </button>
 </div>@endunless
</div></div>

@if($note)
<div class="card"><div class="grid"><label>المبلغ<input type="number" step="0.01" name="amount" value="{{ old('amount',$invoice->amount ?? '') }}" required></label><label>السبب<input name="reason" value="{{ old('reason',$invoice->reason ?? '') }}" required></label></div></div>
@else
<div class="card invoice-lines"><h3>إضافة أصناف الفاتورة</h3><table><thead><tr><th style="width:12%">كود الصنف</th><th style="width:32%">اسم الصنف</th><th>الكمية</th><th>السعر</th><th>الخصم</th><th class="n">الإجمالي</th><th></th></tr></thead><tbody>
<template x-for="(r,i) in rows" :key="'line-'+i"><tr>
 <td data-label="كود الصنف"><input type="text" class="line-code" :name="`lines[${i}][item_code]`" x-model="r.item_code" @focus="$event.currentTarget.select()" @input="matchCode(i)" @keydown.enter.prevent="enterCode(i)" placeholder="الكود" autocomplete="off"><input type="hidden" :name="`lines[${i}][item_id]`" :value="r.item_id"></td>
 <td data-label="اسم الصنف">
  <div class="party-combobox invoice-item-picker" @click.outside="r.item_results_open=false">
   <input type="text" class="line-name" x-model="r.item_name" @focus="$event.currentTarget.select()" @input="searchItems(i)" @keydown.enter.prevent="enterName(i)" @keydown.arrow-down.prevent="moveItemSelection(i,1)" @keydown.arrow-up.prevent="moveItemSelection(i,-1)" @keydown.escape="r.item_results_open=false" role="combobox" aria-autocomplete="list" :aria-expanded="r.item_results_open ? 'true' : 'false'" :aria-controls="`invoice-item-options-${i}`" placeholder="ابحث باسم الصنف" autocomplete="off">
   <div class="party-options" :id="`invoice-item-options-${i}`" x-show="r.item_results_open" x-cloak role="listbox">
    <template x-for="(item,index) in filteredItems(r.item_name)" :key="`invoice-item-${i}-${item.id}`">
     <button type="button" class="party-option" :class="{active:r.item_active_index===index}" role="option" :aria-selected="r.item_active_index===index" @mousedown.prevent="selectItem(i,item)">
      <span class="party-name" x-text="item.name"></span><span class="party-code" x-text="item.code"></span>
     </button>
    </template>
    <div class="party-options-empty" x-show="filteredItems(r.item_name).length===0">لا توجد أصناف مطابقة</div>
   </div>
  </div>
 </td>
 <td data-label="الكمية"><input type="number" class="line-qty" step="0.001" min="0" :name="`lines[${i}][qty]`" x-model="r.qty" @input="mirror()" @keydown.enter.prevent="enterQty(i)"></td>
 <td data-label="السعر"><input type="number" class="line-price" step="0.0001" min="0" :name="`lines[${i}][price]`" x-model="r.price" @input="mirror()" @keydown.enter.prevent="enterPrice(i)"></td>
 <td data-label="الخصم"><input type="number" class="line-discount" step="0.01" min="0" :name="`lines[${i}][discount]`" x-model="r.discount" @input="mirror()" @keydown.enter.prevent="enterDiscount(i)"></td>
 <td class="n" data-label="الإجمالي" x-text="fmt((+r.qty||0)*(+r.price||0)-(+r.discount||0))"></td><td data-label=""><button type="button" class="btn light sm" @click="del(i)">✕</button></td></tr></template>
</tbody></table><button type="button" class="btn light sm" @click="add()">+ صنف</button></div>

<div class="card"><div class="grid">
 <label>خصم الفاتورة<input type="number" step="0.01" min="0" name="discount" x-model="disc"></label>
 <label>الإجمالي<input readonly :value="fmt(total)"></label>
 <label x-show="!isTrade">طريقة الدفع<select name="payment_type" x-model="pay"><option value="credit">آجل (على الحساب)</option><option value="cash">نقدي بالكامل</option><option value="partial">جزء نقدي والباقي آجل</option></select></label>
 <label x-show="!isTrade && pay!=='credit'">الخزينة
  <div class="party-combobox invoice-treasury-picker" @click.outside="treasuryResultsOpen=false">
   <input type="search" x-model="treasurySearch" @input="searchTreasuries()" @keydown.enter.prevent="selectTreasuryOnEnter()" @keydown.arrow-down.prevent="moveTreasurySelection(1)" @keydown.arrow-up.prevent="moveTreasurySelection(-1)" @keydown.escape="treasuryResultsOpen=false" role="combobox" aria-autocomplete="list" :aria-expanded="treasuryResultsOpen ? 'true' : 'false'" aria-controls="invoice-treasury-options" placeholder="ابحث باسم الخزينة أو الكود" autocomplete="off">
   <input type="hidden" name="treasury_id" :value="treasuryId">
   <div id="invoice-treasury-options" class="party-options" x-show="treasuryResultsOpen" x-cloak role="listbox">
    <template x-for="(treasury, index) in filteredTreasuries" :key="'invoice-treasury-'+treasury.id">
     <button type="button" class="party-option" :class="{active: activeTreasuryIndex === index}" role="option" :aria-selected="activeTreasuryIndex === index" @mousedown.prevent="selectTreasury(treasury.id)">
      <span class="party-name" x-text="treasury.name"></span><span class="party-code" x-text="treasury.code + ' — الرصيد ' + treasury.balance"></span>
     </button>
    </template>
    <div class="party-options-empty" x-show="filteredTreasuries.length === 0">لا توجد خزائن مطابقة</div>
   </div>
  </div>
 </label>
 <label x-show="!isTrade && pay==='partial'">المبلغ المدفوع<input type="number" step="0.01" name="paid_amount" x-model="paid"></label>
</div></div>

<div class="card trade" x-show="isTrade" x-cloak><h3>فاتورة البيع (مخزن النشاط التجاري)</h3>
<p class="muted">يُنشأ البيع تلقائيًا بنفس أصناف الشراء، ويمكنك تغيير الأسعار (حتى أعلى من الشراء). رصيد هذا المخزن يبقى صفرًا.</p>
<label>العميل
 <div class="party-combobox invoice-party-picker" @click.outside="salePartyResultsOpen=false">
  <input type="search" x-model="salePartySearch" @input="searchSaleParties()" @keydown.enter.prevent="selectSalePartyOnEnter()" @keydown.arrow-down.prevent="moveSalePartySelection(1)" @keydown.arrow-up.prevent="moveSalePartySelection(-1)" @keydown.escape="salePartyResultsOpen=false" role="combobox" aria-autocomplete="list" :aria-expanded="salePartyResultsOpen ? 'true' : 'false'" aria-controls="invoice-sale-party-options" placeholder="ابحث عن العميل بالاسم أو الكود" autocomplete="off">
  <input type="hidden" name="sale[party_id]" :value="saleParty">
  <div id="invoice-sale-party-options" class="party-options" x-show="salePartyResultsOpen" x-cloak role="listbox">
   <template x-for="(party, index) in filteredSaleParties" :key="'invoice-sale-party-'+party.id">
    <button type="button" class="party-option" :class="{active: activeSalePartyIndex === index}" role="option" :aria-selected="activeSalePartyIndex === index" @mousedown.prevent="selectSaleParty(party)">
     <span class="party-name" x-text="party.name"></span><span class="party-code" x-text="party.code"></span>
    </button>
   </template>
   <div class="party-options-empty" x-show="filteredSaleParties.length === 0">لا توجد نتائج مطابقة</div>
  </div>
 </div>
</label>
<table><thead><tr><th>الصنف</th><th>الكمية</th><th>سعر البيع</th><th>الخصم</th><th class="n">الإجمالي</th></tr></thead><tbody>
<template x-for="(r,i) in saleRows" :key="'s'+i"><tr>
 <td><select :name="isTrade ? `sale[lines][${i}][item_id]` : ''" x-model="r.item_id" @change="saleCustom=true" style="width:100%"><option value="">—</option>@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->code }})</option>@endforeach</select></td>
 <td><input type="number" step="0.001" :name="isTrade ? `sale[lines][${i}][qty]` : ''" x-model="r.qty" @input="saleCustom=true" style="width:110px"></td>
 <td><input type="number" step="0.0001" :name="isTrade ? `sale[lines][${i}][price]` : ''" x-model="r.price" @input="saleCustom=true" style="width:110px"></td>
 <td><input type="number" step="0.01" :name="isTrade ? `sale[lines][${i}][discount]` : ''" x-model="r.discount" @input="saleCustom=true" style="width:90px"></td>
 <td class="n" x-text="fmt((+r.qty||0)*(+r.price||0)-(+r.discount||0))"></td></tr></template></tbody></table>
<div class="cards" style="margin-top:10px"><div><b>إجمالي البيع</b><span x-text="fmt(saleTotal)"></span></div><div><b>إجمالي الشراء</b><span x-text="fmt(sub(rows))"></span></div><div><b>الربح</b><span x-text="fmt(profit)" :style="profit<0?'color:#b42318':''"></span></div></div></div>
@endif
<div class="card"><label>البيان / التفاصيل<textarea name="description" rows="3" placeholder="اكتب بيان الفاتورة أو أي تفاصيل إضافية">{{ old('description',$invoice->description ?? '') }}</textarea></label></div>

<div class="flash" x-show="saveMessage" x-text="saveMessage" x-cloak></div>
<button class="btn invoice-save-button invoice-save-button--{{ $side }}" :disabled="saving">{{ $edit ? 'حفظ التعديلات' : 'حفظ وترحيل' }}</button>
</form>
<div x-show="showPartyModal" x-cloak role="presentation" class="quick-party-backdrop">
    <section class="quick-party-modal" role="dialog" aria-modal="true" aria-labelledby="quick-party-title">
        <div class="top">
            <h3 id="quick-party-title">إضافة {{ $side==='sales'?'عميل':'مورد' }} جديد</h3>
            <button type="button" class="btn light" @click="showPartyModal=false">إغلاق ✕</button>
        </div>
        <form @submit.prevent="createParty($event)">
            <div class="grid">
                <label>الاسم<input name="name" x-model="newParty.name" required maxlength="150"></label>
                <label>الهاتف<input name="phone" x-model="newParty.phone" maxlength="40"></label>
                <label>العنوان<input name="address" x-model="newParty.address" maxlength="200"></label>
            </div>
            <div class="flash" x-show="partyError" x-text="partyError" x-cloak></div>
            <button class="btn" :disabled="partySaving" x-text="partySaving ? 'جارٍ الحفظ…' : 'حفظ واختيار الطرف'"></button>
        </form>
    </section>
</div>
@isset($recent)
<section class="recent-invoices">
    <div class="top" style="margin-top:26px">
        <h2>{{ $T[$type]['list'] }} المسجَّلة في هذه الجلسة
            <span class="recent-count" x-text="recent.length"></span>
        </h2>
        @if($recent->isNotEmpty())
            <button type="button" class="btn light sm" @click="clearRecent()">مسح القائمة</button>
        @endif
    </div>
    <p class="muted">اضغط على أي مستند، أو استخدم الأسهم وEnter للمراجعة.</p>
    <div class="card recent-invoices-card">
        <table id="recent">
            <thead><tr><th>الرقم</th><th>التاريخ</th><th>{{ $side==='sales'?'العميل':'المورد' }}</th><th class="n">الإجمالي</th><th>الحالة</th></tr></thead>
            <tbody>
            <template x-for="r in recent" :key="'recent-'+r.id">
                <tr class="clickrow" tabindex="0" @click="openInvoice(r.id)" @keydown.enter="openInvoice(r.id)">
                    <td x-text="r.no"></td><td x-text="r.date"></td><td x-text="r.party"></td><td class="n" x-text="r.total"></td>
                    <td x-text="r.status==='cancelled'?'ملغاة':'مرحّلة'"></td>
                </tr>
            </template>
            </tbody>
        </table>
    </div>
</section>
@endisset
</div>
@push('scripts')
<style>[x-cloak]{display:none!important}</style>
<script>
(() => {
  const registerInvoiceForm = () => {
  Alpine.data('invForm', (c) => ({
    ...c,
    saveMessage: '',
    saving: false,
    partySearch: c.partySearch,
    confirmedPartyId: Number(c.partyId || 0),
    confirmedPartySearch: c.partySearch,
    partyResultsOpen: false,
    activePartyIndex: -1,
    salePartyResultsOpen: false,
    activeSalePartyIndex: -1,
    salePartySearch: c.salePartySearch || '',
    treasuryResultsOpen: false,
    activeTreasuryIndex: -1,
    showPartyModal: false,
    partySaving: false,
    partyError: '',
    newParty: { name: '', phone: '', address: '' },
    get isTrade() { return this.type === 'purchase' && this.tradeIds.includes(Number(this.wh)); },
    get filteredTreasuries() {
      const query = this.treasurySearch.trim().toLowerCase();
      if (!query) return this.treasuries;
      return this.treasuries.filter(t => `${t.name} ${t.code}`.toLowerCase().includes(query));
    },
    get filteredParties() {
      const query = this.partySearch.trim().toLowerCase();
      if (!query) return this.parties;
      return this.parties.filter(p => `${p.name} ${p.code} ${p.label}`.toLowerCase().includes(query));
    },
    get filteredSaleParties() {
      const query = this.salePartySearch.trim().toLowerCase();
      if (!query) return this.parties;
      return this.parties.filter(p => `${p.name} ${p.code} ${p.label}`.toLowerCase().includes(query));
    },
    searchParties() {
      this.partyId = 0;
      const query = this.partySearch.trim();
      this.partyResultsOpen = query.length > 0;
      this.activePartyIndex = -1;
      if (!query) this.partyResultsOpen = false;
    },
    searchSaleParties() {
      this.saleParty = '';
      const query = this.salePartySearch.trim();
      this.salePartyResultsOpen = query.length > 0;
      this.activeSalePartyIndex = -1;
      if (!query) this.salePartyResultsOpen = false;
    },
    moveSalePartySelection(direction) {
      if (!this.salePartySearch.trim()) {
        this.salePartyResultsOpen = false;
        this.activeSalePartyIndex = -1;
        return;
      }
      const count = this.filteredSaleParties.length;
      if (!count) {
        this.activeSalePartyIndex = -1;
        return;
      }
      this.salePartyResultsOpen = true;
      this.activeSalePartyIndex = this.activeSalePartyIndex < 0
        ? (direction > 0 ? 0 : count - 1)
        : Math.max(0, Math.min(count - 1, this.activeSalePartyIndex + direction));
    },
    selectSaleParty(party) {
      this.saleParty = party.id;
      this.salePartySearch = party.label;
      this.salePartyResultsOpen = false;
      this.activeSalePartyIndex = -1;
      this.saleCustom = true;
    },
    selectSalePartyOnEnter() {
      const query = this.salePartySearch.trim().toLowerCase();
      if (!query) return;
      const matches = this.filteredSaleParties;
      const party = matches.find(p => [p.label, p.name, p.code].some(value => String(value).toLowerCase() === query))
        || matches.find(p => [p.label, p.name, p.code].some(value => String(value).toLowerCase().startsWith(query)))
        || matches[this.activeSalePartyIndex]
        || matches[0];
      if (party) this.selectSaleParty(party);
    },
    movePartySelection(direction) {
      if (!this.partySearch.trim()) {
        this.partyResultsOpen = false;
        this.activePartyIndex = -1;
        return;
      }
      const count = this.filteredParties.length;
      if (!count) {
        this.activePartyIndex = -1;
        return;
      }
      this.partyResultsOpen = true;
      this.activePartyIndex = this.activePartyIndex < 0
        ? (direction > 0 ? 0 : count - 1)
        : Math.max(0, Math.min(count - 1, this.activePartyIndex + direction));
    },
    selectPartyOnEnter() {
      const query = this.partySearch.trim().toLowerCase();
      if (!query) return;
      const matches = this.filteredParties;
      const exact = matches.find(p => [p.label, p.name, p.code].some(value => String(value).toLowerCase() === query));
      const party = exact || matches.find(p => [p.label, p.name, p.code].some(value => String(value).toLowerCase().startsWith(query))) || matches[0];
      if (party) {
        this.selectParty(party, true);
        this.partyResultsOpen = false;
      }
    },
    selectParty(party, normalizeSearch) {
      if (party && this.editing && this.confirmedPartyId && Number(party.id) !== this.confirmedPartyId) {
        if (!window.confirm('هل تريد تغيير الطرف المرتبط بهذه الفاتورة؟')) {
          this.partyId = this.confirmedPartyId;
          this.partySearch = this.confirmedPartySearch;
          return;
        }
      }
      this.partyId = party.id;
      this.confirmedPartyId = Number(party.id);
      this.confirmedPartySearch = party.label;
      if (normalizeSearch) this.partySearch = party.label;
    },
    searchTreasuries() {
      this.treasuryId = '';
      const query = this.treasurySearch.trim();
      this.treasuryResultsOpen = query.length > 0;
      this.activeTreasuryIndex = -1;
      if (!query) this.treasuryResultsOpen = false;
    },
    moveTreasurySelection(direction) {
      if (!this.treasurySearch.trim()) {
        this.treasuryResultsOpen = false;
        this.activeTreasuryIndex = -1;
        return;
      }
      const count = this.filteredTreasuries.length;
      if (!count) {
        this.activeTreasuryIndex = -1;
        return;
      }
      this.treasuryResultsOpen = true;
      this.activeTreasuryIndex = this.activeTreasuryIndex < 0
        ? (direction > 0 ? 0 : count - 1)
        : Math.max(0, Math.min(count - 1, this.activeTreasuryIndex + direction));
    },
    selectTreasuryOnEnter() {
      if (!this.treasurySearch.trim()) {
        this.treasuryResultsOpen = false;
        return;
      }
      const treasury = this.filteredTreasuries[this.activeTreasuryIndex] || this.filteredTreasuries[0];
      if (treasury) this.selectTreasury(treasury.id);
    },
    selectTreasury(id) {
      const treasury = this.treasuries.find(item => Number(item.id) === Number(id));
      if (!treasury) return;
      this.treasuryId = treasury.id;
      this.treasurySearch = `${treasury.name} — ${treasury.code}`;
      this.treasuryResultsOpen = false;
      this.activeTreasuryIndex = -1;
    },
    async createParty(e) {
      this.partyError = '';
      this.partySaving = true;
      try {
        const response = await fetch(c.partyStoreUrl, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': c.csrf, 'Accept': 'application/json' },
          body: new FormData(e.target),
        });
        const data = await response.json();
        if (!response.ok) {
          this.partyError = Object.values(data.errors || {}).flat().join('\n') || data.message || 'تعذر إضافة الطرف.';
          return;
        }
        this.parties.push(data.party);
        if (this.editing && this.confirmedPartyId && !window.confirm('تمت إضافة الطرف الجديد. هل تريد استبدال الطرف الحالي به في الفاتورة؟')) {
          this.partyId = this.confirmedPartyId;
          this.partySearch = this.confirmedPartySearch;
          this.showPartyModal = false;
          this.newParty = { name: '', phone: '', address: '' };
          return;
        }
        this.partyId = data.party.id;
        this.confirmedPartyId = Number(data.party.id);
        this.partySearch = data.party.label;
        this.confirmedPartySearch = data.party.label;
        this.showPartyModal = false;
        this.newParty = { name: '', phone: '', address: '' };
      } catch (error) {
        this.partyError = 'تعذر الاتصال بالخادم. يرجى المحاولة مرة أخرى.';
      } finally {
        this.partySaving = false;
      }
    },
    matchCode(i) {
      const r = this.rows[i];
      const code = String(r.item_code).trim();
      const item = code ? this.items.find(it => it.code === code) : null;
      if (item) {
        r.item_id = item.id;
        r.item_name = item.name;
      } else {
        r.item_id = '';
        if (!code) r.item_name = '';
      }
      this.mirror();
    },
    filteredItems(value) {
      const query = String(value || '').trim().toLowerCase();
      if (!query) return this.items;
      return this.items.filter(item => `${item.name} ${item.code}`.toLowerCase().includes(query));
    },
    searchItems(i) {
      const r = this.rows[i];
      r.item_id = '';
      r.item_code = '';
      r.item_results_open = String(r.item_name || '').trim().length > 0;
      r.item_active_index = -1;
      if (!String(r.item_name || '').trim()) r.item_results_open = false;
      this.mirror();
    },
    moveItemSelection(i, direction) {
      const r = this.rows[i];
      if (!String(r.item_name || '').trim()) {
        r.item_results_open = false;
        r.item_active_index = -1;
        return;
      }
      const matches = this.filteredItems(r.item_name);
      if (!matches.length) {
        r.item_active_index = -1;
        return;
      }
      r.item_results_open = true;
      r.item_active_index = r.item_active_index < 0
        ? (direction > 0 ? 0 : matches.length - 1)
        : Math.max(0, Math.min(matches.length - 1, r.item_active_index + direction));
    },
    selectItem(i, item) {
      const r = this.rows[i];
      r.item_id = item.id;
      r.item_code = item.code;
      r.item_name = item.name;
      r.item_results_open = false;
      r.item_active_index = -1;
      this.mirror();
    },
    matchName(i) {
      const r = this.rows[i];
      const value = String(r.item_name).trim().toLowerCase();
      const matches = this.filteredItems(value);
      const item = matches.find(it => it.name.toLowerCase() === value)
        || matches.find(it => it.name.toLowerCase().startsWith(value));
      if (item) {
        r.item_id = item.id;
        r.item_code = item.code;
        r.item_name = item.name;
      } else {
        r.item_id = '';
        if (!value) r.item_code = '';
      }
      this.mirror();
    },
    enterCode(i) {
      this.matchCode(i);
      queueMicrotask(() => document.querySelectorAll('.invoice-lines .line-qty')[i]?.focus());
    },
    enterName(i) {
      const r = this.rows[i];
      if (!String(r.item_name || '').trim()) {
        r.item_results_open = false;
        r.item_active_index = -1;
        return;
      }
      const matches = this.filteredItems(r.item_name);
      const item = matches[r.item_active_index] || matches[0];
      if (item) {
        this.selectItem(i, item);
      }
      r.item_results_open = false;
      queueMicrotask(() => document.querySelectorAll('.invoice-lines .line-qty')[i]?.focus());
    },
    enterQty(i) {
      queueMicrotask(() => document.querySelectorAll('.invoice-lines .line-price')[i]?.focus());
    },
    enterPrice(i) {
      queueMicrotask(() => document.querySelectorAll('.invoice-lines .line-discount')[i]?.focus());
    },
    enterDiscount(i) {
      if (i !== this.rows.length - 1 || this.addingRow) return;
      this.addingRow = true;
      this.add();
      queueMicrotask(() => document.querySelectorAll('.invoice-lines .line-code')[i + 1]?.focus());
      setTimeout(() => { this.addingRow = false; }, 300);
    },
    sub(rows) { return rows.reduce((s, r) => s + (Number(r.qty) || 0) * (Number(r.price) || 0) - (Number(r.discount) || 0), 0); },
    get total() { return this.sub(this.rows) - (Number(this.disc) || 0); },
    get saleTotal() { return this.sub(this.saleRows); },
    get profit() { return this.saleTotal - this.sub(this.rows); },
    fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); },
    add() {
      const last = this.rows[this.rows.length - 1];
      const lastIsEmpty = last && !last.item_id && !last.item_code && !last.item_name && !last.qty && !last.price;
      if (lastIsEmpty) return;
      this.rows = [...this.rows, { item_id: '', item_code: '', item_name: '', qty: '', price: '', discount: 0 }];
      this.mirror();
    },
    del(i) {
      if (this.rows.length > 1) {
        this.rows.splice(i, 1);
      } else {
        this.rows = [{ item_id: '', item_code: '', item_name: '', qty: '', price: '', discount: 0 }];
      }
      this.mirror();
    },
    mirror() { if (!this.saleCustom) { this.saleRows = this.rows.map(r => ({ ...r, discount: 0 })); } },
    async openInvoice(id) {
      const root = document.querySelector('[data-invoice-entry]');
      const component = root && window.Livewire.find(root.getAttribute('wire:id'));
      if (!component) {
        alert('تعذر فتح الفاتورة. يرجى تحديث الصفحة والمحاولة مرة أخرى.');
        return;
      }
      try {
        await component.$call('viewInvoice', id);
      } catch (error) {
        alert(error.message || 'تعذر تحميل تفاصيل الفاتورة.');
      }
    },
    async clearRecent() {
      const root = document.querySelector('[data-invoice-entry]');
      const component = root && window.Livewire.find(root.getAttribute('wire:id'));
      if (!component) {
        alert('تعذر مسح قائمة الفواتير. يرجى تحديث الصفحة والمحاولة مرة أخرى.');
        return;
      }
      try {
        await component.$call('clearRecent');
        this.recent = [];
      } catch (error) {
        alert(error.message || 'تعذر مسح قائمة الفواتير.');
      }
    },
    formData(form) {
      const data = {};
      for (const [name, value] of new FormData(form)) {
        const keys = name.match(/[^[\]]+/g);
        if (!keys) continue;
        let target = data;
        keys.forEach((key, index) => {
          if (index === keys.length - 1) {
            target[key] = value;
            return;
          }
          const next = keys[index + 1];
          if (!target[key]) target[key] = /^\d+$/.test(next) ? [] : {};
          target = target[key];
        });
      }
      return data;
    },
    async submit(e) {
      const f = e.target;
      this.saveMessage = '';
      this.saving = true;
      try {
        const componentRoot = document.querySelector('[data-invoice-entry]');
        const component = componentRoot && window.Livewire.find(componentRoot.getAttribute('wire:id'));
        if (!component) throw new Error('تعذر تهيئة مكوّن Livewire.');

        const payload = this.formData(f);
        const warnings = await component.$call('check', payload);
        for (const warning of warnings) {
          if (!confirm(warning)) return;
        }

        if (this.editing) {
          f.submit();
          return;
        }

        const result = await component.$call('store', payload);
        if (result.errors) {
          alert(Object.values(result.errors).flat().join('\n'));
          return;
        }

        this.recent = [...this.recent.filter(r => String(r.id) !== String(result.invoice.id)), result.invoice]
          .sort((a, b) => Number(a.no) - Number(b.no));
        this.saveMessage = result.message;
        this.resetAfterSave(f);
        queueMicrotask(() => document.querySelector('[name="party_search"]')?.focus());
      } catch (error) {
        alert(error.message || 'تعذر حفظ الفاتورة. يرجى المحاولة مرة أخرى.');
      } finally {
        this.saving = false;
      }
    },
    resetAfterSave(f) {
      f.reset();
      this.partyId = 0;
      this.confirmedPartyId = 0;
      this.partySearch = '';
      this.confirmedPartySearch = '';
      this.partyResultsOpen = false;
      this.activePartyIndex = -1;
      this.treasuryId = '';
      this.treasurySearch = '';
      this.treasuryResultsOpen = false;
      this.activeTreasuryIndex = -1;
      this.wh = this.warehouseDefault;
      this.pay = 'credit';
      this.paid = 0;
      this.disc = 0;
      this.rows = [{ item_id: '', item_code: '', item_name: '', qty: '', price: '', discount: 0 }];
      this.saleParty = '';
      this.salePartySearch = '';
      this.salePartyResultsOpen = false;
      this.activeSalePartyIndex = -1;
      this.saleRows = [{ item_id: '', item_code: '', item_name: '', qty: '', price: '', discount: 0 }];
      this.saleCustom = false;
      this.mirror();
    },
    init() {
      if (!this.editing) {
        this.rows = this.rows.slice(0, 1);
      }
      this.addingRow = false;
      this.rows.forEach((r, i) => { if (r.item_id) { const item = this.items.find(it => String(it.id) === String(r.item_id)); if (item) { r.item_code = item.code; r.item_name = item.name; } } });
      this.mirror();
    },
  }));
  };

  if (window.Alpine) {
    registerInvoiceForm();
  } else {
    document.addEventListener('alpine:init', registerInvoiceForm, { once: true });
  }
})();
</script>
@endpush
@endsection
