@extends('layouts.app')
@section('content')
@php
 $num = fn($n,$d=2)=>rtrim(rtrim(number_format((float)$n,$d,'.',''),'0'),'.');
 $qty = fn($n)=>rtrim(rtrim(number_format((float)$n,3),'0'),'.')?:'0';
 $dated = in_array($key,['party_statement','item_card','item_detail','sales','purchases','treasury_statement']);
@endphp
<div class="top"><h2>{{ $title }}</h2><div class="noprint"><a class="btn light" href="{{ route('reports') }}">كل التقارير</a> @if($run && $key==='party_statement' && $data)<a class="btn light" href="{{ route('reports.party-statement.pdf', ['party_id' => $q['party_id'], 'from' => $from, 'to' => $to]) }}">تنزيل PDF</a>@endif @if($run && $key==='item_card' && $data)<a class="btn light" href="{{ route('reports.item-card.pdf', ['item_id' => $q['item_id'], 'from' => $from, 'to' => $to, 'warehouse_id' => $q['warehouse_id'] ?? null]) }}">تنزيل PDF</a>@endif @if($run)<button class="btn light" type="button" onclick="window.print()">طباعة</button>@endif</div></div>
<form class="card noprint {{ $key === 'party_statement' ? 'party-statement-filter' : '' }} {{ $key === 'stock_balances' ? 'inventory-filter' : '' }} {{ $key === 'item_card' ? 'item-card-filter' : '' }} {{ $key === 'treasury_statement' ? 'treasury-statement-filter' : '' }} {{ $key === 'book_totals' ? 'book-totals-filter' : '' }}" method="get"><input type="hidden" name="run" value="1">
@if($key==='book_totals')
<div class="book-totals-filter-heading">
    <span class="book-totals-filter-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5m0 14h16M8 15v-4m4 4V7m4 8V9"></path></svg></span>
    <div><h3>تحديد نطاق الأذون</h3><p>اختر المخزن وأرقام الأذون لمطابقة إجمالي المبيعات مع الدفتر.</p></div>
</div>
@endif
<div class="grid">
@if($key==='party_statement')
@php
 $selectedParty = $parties->firstWhere('id', (int)($q['party_id'] ?? 0));
@endphp
<label>العميل / المورد
  <div class="party-combobox party-report-combobox" id="party-report-combobox">
    <input type="search" id="party-report-search" value="{{ $selectedParty ? $selectedParty->name.' ('.$selectedParty->code.')' : '' }}" placeholder="ابحث بالاسم أو الكود" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false">
    <input type="hidden" name="party_id" id="party-report-id" value="{{ $selectedParty ? $selectedParty->id : '' }}" required>
    <div class="party-options" id="party-report-options" role="listbox" hidden></div>
  </div>
</label>
@endif
@if($key==='item_card')
@php
 $selectedItem = $items->firstWhere('id', (int) ($q['item_id'] ?? 0));
 $itemOptions = $items->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'code' => $item->code])->values();
@endphp
<label>الصنف
  <div class="party-combobox item-report-combobox" id="item-report-combobox">
    <input type="search" id="item-report-search" value="{{ $selectedItem ? $selectedItem->name.' ('.$selectedItem->code.')' : '' }}" placeholder="ابحث باسم الصنف أو الكود" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="item-report-options">
    <input type="hidden" name="item_id" id="item-report-id" value="{{ $selectedItem?->id }}" required>
    <div class="party-options" id="item-report-options" role="listbox" hidden></div>
  </div>
</label>
@elseif($key==='item_detail')
<label>الصنف<select name="item_id" required><option value="">— اختر —</option>@foreach($items as $i)<option value="{{ $i->id }}" @selected(($q['item_id']??'')==$i->id)>{{ $i->name }} ({{ $i->code }})</option>@endforeach</select></label>
@endif
@if(in_array($key,['stock_balances','item_card']))<label>المخزن<select name="warehouse_id"><option value="">كل المخازن</option>@foreach($warehouses->where('is_trade', false) as $w)<option value="{{ $w->id }}" @selected(($q['warehouse_id']??'')==$w->id)>{{ $w->name }}</option>@endforeach</select></label>@endif
@if($key==='book_totals')
<label>المخزن<select name="warehouse_id">@foreach($warehouses->where('is_trade',false) as $w)<option value="{{ $w->id }}" @selected($wh==$w->id)>{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></label>
<label>من رقم إذن<input type="number" min="1" name="from_no" value="{{ $q['from_no'] ?? 1 }}"></label><label>إلى رقم إذن<input type="number" min="1" name="to_no" value="{{ $q['to_no'] ?? 25 }}"></label>
@endif
@if($key==='treasury_statement')<label>الخزينة<select name="treasury_id" required>@foreach($treasuries as $t)<option value="{{ $t->id }}" @selected(($q['treasury_id']??'')==$t->id)>{{ $t->name }}</option>@endforeach</select></label>@endif
@if($dated)<label>من تاريخ<input type="date" name="from" lang="ar" dir="ltr" title="يوم/شهر/سنة" value="{{ $from }}"></label><label>إلى تاريخ<input type="date" name="to" lang="ar" dir="ltr" title="يوم/شهر/سنة" value="{{ $to }}"></label>@endif
</div><button class="btn {{ $key === 'item_card' ? 'item-card-preview-button' : '' }} {{ $key === 'treasury_statement' ? 'treasury-statement-preview-button' : '' }} {{ $key === 'book_totals' ? 'book-totals-preview-button' : '' }}">{{ $key === 'stock_balances' ? 'عرض الجرد' : ($key === 'item_card' ? 'معاينة حركة الصنف' : 'معاينة') }}</button></form>

@if($run && !$data && $key!=='modified_invoices')<div class="err">أكمل البيانات المطلوبة (الطرف / الصنف / الخزينة / نطاق الأرقام).</div>@endif
@if($run && $data)
@switch($key)
@case('party_statement')
 <div class="party-statement-header">
   <div>
     <span>شركة الغربية للدواجن</span>
     <h3>كشف حساب: {{ $data['party']->name }}</h3>
     <p>حساب عميل / مورد</p>
   </div>
   <div class="party-statement-period">
     <span>الفترة</span>
     <strong>{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</strong>
   </div>
 </div>
 <div class="party-statement-summary">
   <div class="{{ $data['open']>0?'party-balance--debit':($data['open']<0?'party-balance--credit':'') }}"><span>الرصيد قبل الفترة</span><strong>{{ $num(abs($data['open'])) }}</strong><small>{{ $data['open']>0?'مدين':($data['open']<0?'دائن':'متوازن') }}</small></div>
   <div class="party-statement-total--debit"><span>إجمالي مدين</span><strong>{{ $num($data['dr']) }}</strong></div>
   <div class="party-statement-total--credit"><span>إجمالي دائن</span><strong>{{ $num($data['cr']) }}</strong></div>
   <div class="closing-balance {{ $data['end']>0?'party-balance--debit':($data['end']<0?'party-balance--credit':'') }}"><span>الرصيد بنهاية الفترة</span><strong>{{ $num(abs($data['end'])) }}</strong><small>{{ $data['end']>0?'مدين':($data['end']<0?'دائن':'متوازن') }}</small></div>
 </div>
 <div class="party-statement-opening {{ $data['open']>0?'party-balance--debit':($data['open']<0?'party-balance--credit':'') }}">
   <span>الرصيد المرحل قبل الفترة</span>
   <strong>{{ $num(abs($data['open'])) }} {{ $data['open']>0?'مدين':($data['open']<0?'دائن':'متوازن') }}</strong>
 </div>
 @foreach($data['sections'] as $section)
   <div class="card party-statement-section">
     <div class="party-statement-section-title">
       <h3>{{ $section['title'] }}</h3>
       <span>{{ $section['count'] }} حركة</span>
     </div>
     <table class="party-statement-table">
       <thead><tr><th>التاريخ</th><th>رقم المستند</th><th>البيان والتفاصيل</th><th class="n party-balance--debit">مدين</th><th class="n party-balance--credit">دائن</th></tr></thead>
       <tbody>
         @foreach($section['rows'] as $e)
           <tr>
             <td>{{ \Carbon\Carbon::parse($e['d'])->format('d/m/Y') }}</td>
             <td class="document-number">{{ $e['n'] }}</td>
             <td class="statement-description">
               <b>{{ $e['t'] }}</b>
               @if(!empty($e['lines']))
                 <div class="statement-lines">
                   @foreach($e['lines'] as $line)
                     <div class="statement-line">
                       <span>{{ $line['name'] }}</span>
                       <span>الكمية: {{ $qty($line['qty']) }}</span>
                       <span>السعر: {{ $num($line['price']) }}</span>
                       <span>الإجمالي: {{ $num($line['total']) }}</span>
                     </div>
                   @endforeach
                 </div>
               @endif
               @if(!empty($e['description']))
                 <small class="statement-description-extra">البيان: {{ $e['description'] }}</small>
               @endif
               @if(empty($e['lines']) && (isset($e['treasury']) || $e['sub']))
                 @if($e['sub'])<small>{{ $e['sub'] }}</small>@endif
                 @if(!empty($e['treasury']))<small>الخزينة: {{ $e['treasury'] }}</small>@endif
               @endif
             </td>
             <td class="n party-balance--debit">{{ $e['dr']?$num($e['dr']):'' }}</td>
             <td class="n party-balance--credit">{{ $e['cr']?$num($e['cr']):'' }}</td>
           </tr>
         @endforeach
         <tr class="statement-section-total">
           <td colspan="3"><b>إجمالي {{ $section['title'] }}</b></td>
           <td class="n party-balance--debit">{{ $num($section['dr']) }}</td>
           <td class="n party-balance--credit">{{ $num($section['cr']) }}</td>
         </tr>
       </tbody>
     </table>
   </div>
 @endforeach
 <div class="party-statement-final {{ $data['end']>0?'party-balance--debit':($data['end']<0?'party-balance--credit':'') }}">
   <span>الرصيد النهائي حتى الآن</span>
   <strong>{{ $num(abs($data['current'])) }} {{ $data['current']>0?'مدين':($data['current']<0?'دائن':'متوازن') }}</strong>
 </div>
 @break
@case('party_balances')
 <div class="card"><table><tr><th>الاسم</th><th class="n">الرصيد</th><th>الحالة</th></tr>@foreach($data['rows'] as $r)<tr><td>{{ $r['party']->name }}</td><td class="n {{ $r['balance']>0?'party-balance--debit':($r['balance']<0?'party-balance--credit':'') }}">{{ $r['balance']==0 ? $num(0) : $num(abs($r['balance'])) }}</td><td class="party-balance-status {{ $r['balance']>0?'party-balance--debit':($r['balance']<0?'party-balance--credit':'') }}">{{ $r['balance']>0?'مدين':($r['balance']<0?'دائن':'متوازن') }}</td></tr>@endforeach
 <tr class="sum party-balance-total--debit"><td>الإجمالي المدين</td><td class="n" colspan="2">{{ $num($data['dr']) }}</td></tr>
 <tr class="sum party-balance-total--credit"><td>الإجمالي الدائن</td><td class="n" colspan="2">{{ $num($data['cr']) }}</td></tr></table></div>
 @break
@case('item_card')
 <div class="item-card-heading">
   <div><span>بطاقة الصنف</span><h3>{{ $data['item']->name }}</h3><p>الكود: {{ $data['item']->code }} <span>الوحدة: {{ $data['item']->unit }}</span></p></div>
   <div class="item-card-period"><span>الفترة</span><strong>{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</strong><small>المخزن: {{ $data['warehouse']?->name ?? 'كل المخازن' }}</small></div>
 </div>
 <div class="item-card-summary">
   <div><span>الرصيد أول المدة</span><strong>{{ $qty($data['open']) }}</strong></div>
   <div><span>إجمالي الوارد</span><strong>{{ $qty($data['in']) }}</strong><small>{{ $num($data['in_value']) }} قيمة</small></div>
   <div><span>إجمالي الصادر</span><strong>{{ $qty($data['out']) }}</strong><small>{{ $num($data['out_value']) }} قيمة</small></div>
 </div>
 <div class="card item-movement-card"><div class="table-wrap"><table class="item-movement-table">
   <thead><tr><th>التاريخ</th><th>نوع المستند / الرقم</th><th>المخزن</th><th>الطرف (المورد / العميل)</th><th class="n">وارد</th><th class="n">صادر</th><th class="n">السعر</th><th class="n">الخصم</th><th class="n">الإجمالي</th></tr></thead>
   <tbody>
   @php $lastMovementSection = null; @endphp
   @forelse($data['rows'] as $r)
     @if($lastMovementSection !== $r['section'])
       <tr class="item-movement-section"><th colspan="9">{{ $r['section'] }}</th></tr>
       @php $lastMovementSection = $r['section']; @endphp
     @endif
     <tr class="{{ $r['status'] ? 'item-movement-cancelled' : '' }}">
       <td>{{ \Carbon\Carbon::parse($r['date'])->format('d/m/Y') }}@if($r['status'])<small>{{ $r['status'] }}</small>@endif</td>
       <td><strong>{{ $r['kind'] }}</strong><small>{{ $r['ref'] ? 'رقم '.$r['ref'] : '—' }}</small>@if($r['ref_no'])<small>مرجع: {{ $r['ref_no'] }}</small>@endif @if($r['notes'])<small>{{ $r['notes'] }}</small>@endif</td>
       <td>{{ $r['warehouse'] ?: '—' }}</td><td>{{ $r['party'] ?: '—' }}</td>
       <td class="n">{{ $r['in'] ? $qty($r['in']) : '—' }}</td><td class="n">{{ $r['out'] ? $qty($r['out']) : '—' }}</td>
       <td class="n">{{ $num($r['price'], 4) }}</td><td class="n">{{ $r['discount'] ? $num($r['discount']) : '—' }}</td><td class="n"><strong>{{ $num($r['total']) }}</strong></td>
     </tr>
   @empty
     <tr><td colspan="9" class="item-movement-empty">لا توجد حركات للصنف خلال الفترة المحددة.</td></tr>
   @endforelse
   </tbody>
 </table></div></div>
 <div class="item-card-ending">
   <div><span>الرصيد آخر المدة</span><strong>{{ $qty($data['close']) }} {{ $data['item']->unit }}</strong></div>
   <div><span>الرصيد المتاح الآن</span><strong>{{ $qty($data['available']) }} {{ $data['item']->unit }}</strong></div>
 </div>
 @break
@case('item_detail')
 <div class="cards"><div><b>الصنف</b>{{ $data['item']->name }}</div><div><b>رصيد أول المدة</b>{{ $qty($data['open']) }}</div><div><b>رصيد آخر المدة</b>{{ $qty($data['close']) }}</div></div>
 @php $first = null; @endphp
 @foreach($data['sections'] as $s)@php $side = in_array($s['type'],['purchase','preturn']) ? 'p' : 's'; @endphp
 @if($first!==null && $first!==$side)<div style="height:4px;background:linear-gradient(90deg,#2e7d52,#1f5f8b);border-radius:4px;margin:22px 0"></div>@endif @php $first = $side; @endphp
 <div class="card"><table><tr class="sec {{ $side==='s'?'blue':'' }}"><td colspan="6">{{ $s['title'] }}</td></tr><tr><th>فاتورة</th><th>تاريخ</th><th class="n">كمية</th><th class="n">سعر</th><th class="n">خصم</th><th class="n">إجمالي</th></tr>
 @foreach($s['rows'] as $r)<tr><td>{{ $r['inv']->party->name }} — {{ $r['inv']->no }}</td><td>{{ $r['inv']->date->format('d/m/Y') }}</td><td class="n">{{ $qty($r['qty']) }}</td><td class="n">{{ $num($r['price']) }}</td><td class="n">{{ $num($r['disc']) }}</td><td class="n">{{ $num($r['total']) }}</td></tr>@endforeach
 <tr class="sum"><td colspan="2">إجمالي {{ $s['title'] }}</td><td class="n">{{ $qty($s['qty']) }}</td><td></td><td></td><td class="n">{{ $num($s['total']) }}</td></tr></table></div>@endforeach
 @break
@case('stock_balances')
 @php $stockWarehouse = $warehouses->firstWhere('id', (int) ($q['warehouse_id'] ?? 0)); @endphp
 <div class="inventory-result">
   <div><span>المخزن</span><strong>{{ $stockWarehouse?->name ?? 'كل المخازن' }}</strong></div>
   <div><span>عدد الأصناف</span><strong>{{ count($data) }}</strong></div>
 </div>
 <div class="card inventory-table"><table><thead><tr><th>اسم الصنف</th><th class="n">الرصيد المتاح</th></tr></thead><tbody>
 @forelse($data as $s)<tr><td>{{ $s->item->name }}</td><td class="n"><strong>{{ $qty($s->qty) }}</strong></td></tr>@empty<tr><td colspan="2" class="inventory-empty">لا توجد أصناف مسجلة في هذا المخزن.</td></tr>@endforelse
 </tbody></table></div>
 @break
@case('book_totals')
 @php $totalBookQuantity = array_sum(array_column($data['rows'], 'qty')); @endphp
 <div class="book-totals-summary">
   <div><span>المخزن</span><strong>{{ $data['warehouse']->name }}</strong></div>
   <div><span>نطاق الأذون</span><strong>{{ $q['from_no'] }} — {{ $q['to_no'] }}</strong></div>
   <div><span>الأذون الموجودة</span><strong>{{ $data['count'] }} <small>من {{ $data['range'] }}</small></strong></div>
   <div><span>إجمالي الكميات</span><strong>{{ $qty($totalBookQuantity) }}</strong></div>
 </div>
 <section class="card book-totals-results">
   <div class="book-totals-results-heading">
     <div><span>تقرير المبيعات</span><h3>إجمالي المبيعات حسب الصنف</h3></div>
     <span class="book-totals-item-count">{{ count($data['rows']) }} صنف</span>
   </div>
   <div class="book-totals-table-wrap">
     <table class="book-totals-table">
       <thead><tr><th>كود الصنف</th><th>الصنف</th><th>الوحدة</th><th class="n">إجمالي الكمية</th></tr></thead>
       <tbody>
         @forelse($data['rows'] as $r)
           <tr><td><span class="book-totals-item-code">{{ $r['item']->code }}</span></td><td><strong>{{ $r['item']->name }}</strong></td><td>{{ $r['item']->unit }}</td><td class="n"><strong>{{ $qty($r['qty']) }}</strong></td></tr>
         @empty
           <tr><td colspan="4" class="book-totals-empty">لا توجد مبيعات مسجلة ضمن نطاق الأذون المحدد.</td></tr>
         @endforelse
         <tr class="book-totals-total-row"><td colspan="3">إجمالي الكميات لكل الأصناف</td><td class="n">{{ $qty($totalBookQuantity) }}</td></tr>
       </tbody>
     </table>
   </div>
   <div class="book-totals-number-coverage">
     <div><b>أرقام الأذون المسجلة</b><span>{{ implode('، ', $data['numbers']) ?: '—' }}</span></div>
     @if($data['missing'])
       <div class="book-totals-missing"><b>أذون غير موجودة أو ملغاة</b><span>{{ implode('، ', $data['missing']) }}</span></div>
     @else
       <div class="book-totals-complete"><b>اكتمال النطاق</b><span>جميع أرقام الأذون موجودة.</span></div>
     @endif
   </div>
 </section>
 @break
@case('sales')@case('purchases')
 <div class="card"><table><tr><th>الرقم</th><th>التاريخ</th><th>الطرف</th><th>المخزن</th><th class="n">الإجمالي</th><th class="n">المدفوع</th></tr>@foreach($data['rows'] as $i)<tr><td>{{ $i->no }}</td><td>{{ $i->date->format('d/m/Y') }}</td><td>{{ $i->party->name }}</td><td>{{ $i->warehouse?->name }}</td><td class="n">{{ $num($i->total()) }}</td><td class="n">{{ $num($i->paid_amount) }}</td></tr>@endforeach
 <tr class="sum"><td colspan="4">الإجمالي</td><td class="n">{{ $num($data['total']) }}</td><td class="n">{{ $num($data['paid']) }}</td></tr></table></div>
 @break
@case('treasury_statement')
 <div class="cards"><div><b>{{ $data['treasury']->name }}</b>من {{ $from }} إلى {{ $to }}</div><div><b>رصيد أول المدة</b>{{ $num($data['open']) }}</div><div><b>الرصيد</b>{{ $num($data['close']) }}</div></div>
 <div class="card"><table><tr><th>التاريخ</th><th>البيان</th><th class="n">وارد</th><th class="n">صادر</th><th class="n">الرصيد</th></tr>@foreach($data['rows'] as $r)<tr><td>{{ \Carbon\Carbon::parse($r['date'])->format('d/m/Y') }}</td><td style="white-space:normal">{{ $r['note'] }}</td><td class="n">{{ $r['in']?$num($r['in']):'' }}</td><td class="n">{{ $r['out']?$num($r['out']):'' }}</td><td class="n">{{ $num($r['bal']) }}</td></tr>@endforeach</table></div>
 @break
@case('modified_invoices')
 <div class="card"><table><tr><th>الفاتورة</th><th>الطرف</th><th>المستخدم</th><th>الوقت</th><th>ملاحظة</th></tr>@foreach($data as $r)<tr><td>@if($r['invoice'])<a href="{{ route('invoices.show',$r['invoice']) }}">{{ $r['invoice']->title() }}</a>@endif</td><td>{{ $r['invoice']?->party->name }}</td><td>{{ $r['log']->user?->name }}</td><td>{{ $r['log']->created_at->format('d/m/Y H:i') }}</td><td>{{ $r['log']->note }}</td></tr>@endforeach</table></div>
 @break
@endswitch
@endif
@push('scripts')
@if($key === 'party_statement')
<script>
(() => {
    const combobox = document.getElementById('party-report-combobox');
    if (!combobox) return;

    const input = document.getElementById('party-report-search');
    const hiddenId = document.getElementById('party-report-id');
    const options = document.getElementById('party-report-options');
    const form = combobox.closest('form');
    const suggestionsUrl = @json(route('search.party.suggestions'));
    let timer;
    let activeIndex = -1;
    let matches = [];

    const closeOptions = () => {
        options.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    };

    const selectParty = (party) => {
        input.value = party.name + ' (' + party.code + ')';
        hiddenId.value = party.id;
        closeOptions();
    };

    const render = () => {
        options.innerHTML = '';
        activeIndex = -1;
        if (!matches.length) {
            options.innerHTML = '<div class="party-options-empty">لا توجد نتائج مطابقة</div>';
        } else {
            matches.forEach((party, index) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'party-option';
                button.setAttribute('role', 'option');
                button.dataset.index = index;
                button.innerHTML = '<span class="party-name"></span><span class="party-code"></span>';
                button.querySelector('.party-name').textContent = party.name;
                button.querySelector('.party-code').textContent = party.code;
                button.addEventListener('mousedown', event => {
                    event.preventDefault();
                    selectParty(party);
                });
                options.appendChild(button);
            });
        }
        options.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const search = async () => {
        const q = input.value.trim();
        hiddenId.value = '';
        if (q.length < 1) {
            matches = [];
            closeOptions();
            return;
        }

        try {
            const response = await fetch(suggestionsUrl + '?q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            matches = await response.json();
            render();
        } catch (_) {
            matches = [];
            closeOptions();
        }
    };

    input.addEventListener('input', () => {
        hiddenId.value = '';
        input.setCustomValidity('');
        clearTimeout(timer);
        timer = setTimeout(search, 180);
    });

    input.addEventListener('keydown', event => {
        const buttons = [...options.querySelectorAll('.party-option')];
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (!buttons.length) return;
            event.preventDefault();
            const direction = event.key === 'ArrowDown' ? 1 : -1;
            activeIndex = (activeIndex + direction + buttons.length) % buttons.length;
            buttons.forEach((button, index) => button.classList.toggle('active', index === activeIndex));
            buttons[activeIndex].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Enter' && activeIndex >= 0 && matches[activeIndex]) {
            event.preventDefault();
            selectParty(matches[activeIndex]);
        } else if (event.key === 'Escape') {
            closeOptions();
        }
    });

    document.addEventListener('click', event => {
        if (!combobox.contains(event.target)) closeOptions();
    });

    form.addEventListener('submit', event => {
        if (!hiddenId.value) {
            event.preventDefault();
            input.focus();
            input.setCustomValidity('اختر عميلًا أو موردًا من نتائج البحث');
            input.reportValidity();
        } else {
            input.setCustomValidity('');
        }
    });
})();
</script>
@endif
@if($key === 'item_card')
<script>
(() => {
    const combobox = document.getElementById('item-report-combobox');
    if (!combobox) return;

    const input = document.getElementById('item-report-search');
    const hiddenId = document.getElementById('item-report-id');
    const options = document.getElementById('item-report-options');
    const form = combobox.closest('form');
    const items = @json($itemOptions);
    let activeIndex = -1;
    let matches = [];

    const closeOptions = () => {
        options.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    };

    const selectItem = item => {
        input.value = item.name + ' (' + item.code + ')';
        hiddenId.value = item.id;
        input.setCustomValidity('');
        closeOptions();
    };

    const render = term => {
        const query = (term || '').trim().toLocaleLowerCase();
        matches = items.filter(item => !query || (item.name + ' ' + item.code).toLocaleLowerCase().includes(query)).slice(0, 40);
        options.innerHTML = '';
        activeIndex = -1;

        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'party-options-empty';
            empty.textContent = 'لا توجد أصناف مطابقة';
            options.appendChild(empty);
        } else {
            matches.forEach((item, index) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'party-option';
                button.setAttribute('role', 'option');
                button.dataset.index = index;
                const name = document.createElement('span');
                name.className = 'party-name';
                name.textContent = item.name;
                const code = document.createElement('span');
                code.className = 'party-code';
                code.textContent = item.code;
                button.append(name, code);
                button.addEventListener('mousedown', event => {
                    event.preventDefault();
                    selectItem(item);
                });
                options.appendChild(button);
            });
        }

        options.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    input.addEventListener('focus', () => render(''));
    input.addEventListener('input', () => {
        hiddenId.value = '';
        input.setCustomValidity('');
        render(input.value);
    });

    input.addEventListener('keydown', event => {
        const buttons = [...options.querySelectorAll('.party-option')];
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (!buttons.length) return;
            event.preventDefault();
            const direction = event.key === 'ArrowDown' ? 1 : -1;
            activeIndex = (activeIndex + direction + buttons.length) % buttons.length;
            buttons.forEach((button, index) => button.classList.toggle('active', index === activeIndex));
            buttons[activeIndex].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Enter' && activeIndex >= 0 && matches[activeIndex]) {
            event.preventDefault();
            selectItem(matches[activeIndex]);
        } else if (event.key === 'Escape') {
            closeOptions();
        }
    });

    document.addEventListener('click', event => {
        if (!combobox.contains(event.target)) closeOptions();
    });

    form.addEventListener('submit', event => {
        if (!hiddenId.value) {
            event.preventDefault();
            input.focus();
            input.setCustomValidity('اختر صنفًا من نتائج البحث');
            input.reportValidity();
        }
    });
})();
</script>
@endif
@endpush
@endsection
