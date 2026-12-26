@extends('layouts.app')
@section('content')
@php $T = \App\Models\Invoice::TYPES; @endphp
@php $invoiceSide = $T[$invoice->type]['side']; @endphp
@php $permissionPrefix = in_array($invoice->type, ['sale', 'sreturn', 'scredit'], true) ? 'sales' : 'purchases'; @endphp
<div class="top invoice-page-heading invoice-page-heading--{{ $invoiceSide }}"><h2>{{ $invoice->title() }} @if($invoice->status==='cancelled')<span class="badge off">ملغاة</span>@endif</h2>
<div class="noprint">@can($permissionPrefix.'.view')<a class="btn light" href="{{ route('invoices.pdf', $invoice) }}">تنزيل PDF</a><button class="btn light" type="button" onclick="window.print()">طباعة</button>@endcan
@can($permissionPrefix.'.edit')@if($invoice->status==='posted')<a class="btn" href="{{ route('invoices.edit',$invoice) }}">تعديل</a>@endif @endcan
<a class="btn light" href="{{ route('invoices.index',$T[$invoice->type]['side']) }}?type={{ $invoice->type }}">رجوع</a></div></div>
<div class="printable invoice-printable">
<div class="print-brand">
    <div class="print-brand-logo"><x-application-logo variant="pdf" /></div>
    <div class="print-brand-name"><strong>الغربية للدواجن</strong></div>
</div>
<h1 class="print-document-title">{{ $invoice->title() }}@if($invoice->status==='cancelled') — ملغاة@endif</h1>
<div class="cards invoice-details invoice-details--{{ $invoiceSide }}"><div><b>{{ $T[$invoice->type]['side']==='sales'?'العميل':'المورد' }}</b>{{ $invoice->party->name }}</div><div><b>التاريخ</b>{{ $invoice->date->format('d/m/Y') }}</div>
<div><b>المخزن</b>{{ $invoice->warehouse?->name ?? '—' }}</div><div><b>طريقة الدفع</b>{{ ['credit'=>'آجل','cash'=>'نقدي','partial'=>'جزئي'][$invoice->payment_type] }}@if($invoice->treasury) — {{ $invoice->treasury->name }} ({{ number_format($invoice->paid_amount,2) }})@endif</div>
<div><b>الإجمالي</b>{{ number_format($invoice->total(),2) }}</div>
@if(trim((string)$invoice->ref_no)!=='')<div><b>الرقم المرجعي</b>{{ $invoice->ref_no }}</div>@endif
<div><strong>أضافها</strong> {{ $invoice->creator?->name ?? 'غير معروف' }}<small class="voucher-audit-date">تاريخ الإضافة: {{ $invoice->created_at?->format('d/m/Y H:i') ?? '—' }}</small></div>
@if($lastEdit)<div><strong>عدلها</strong> {{ $lastEdit->user?->name ?? 'غير معروف' }}<small class="voucher-audit-date">تاريخ آخر تعديل: {{ $lastEdit->created_at?->format('d/m/Y H:i') ?? '—' }}</small></div>@endif</div>
@if($invoice->linked)<div class="flash">مرتبطة بـ <a href="{{ route('invoices.show',$invoice->linked) }}" data-open-document="invoice" data-document-id="{{ $invoice->linked->id }}">{{ $invoice->linked->title() }}</a> (مخزن النشاط التجاري)</div>@endif
@foreach($invoice->children as $c)<div class="flash">فاتورة البيع المرتبطة: <a href="{{ route('invoices.show',$c) }}" data-open-document="invoice" data-document-id="{{ $c->id }}">{{ $c->title() }}</a>@if($c->status==='cancelled') — ملغاة@endif</div>@endforeach
@if(trim((string)$invoice->description)!=='')<div class="card"><h3>البيان / التفاصيل</h3><p style="white-space:pre-wrap;margin:0">{{ $invoice->description }}</p></div>@endif
@if($invoice->isNote())<div class="card"><b>المبلغ:</b> {{ number_format($invoice->amount,2) }} — <b>السبب:</b> {{ $invoice->reason }}</div>
@else<div class="card invoice-lines invoice-show-lines invoice-lines--{{ $invoiceSide }}"><table><tr><th>الصنف</th><th class="n">الكمية</th><th class="n">السعر</th><th class="n">الخصم</th><th class="n">الإجمالي</th></tr>
@foreach($invoice->lines as $l)<tr><td>{{ $l->item->name }} ({{ $l->item->code }})</td><td class="n" data-label="الكمية">{{ rtrim(rtrim(number_format($l->qty,3),'0'),'.') }}</td><td class="n" data-label="السعر">{{ number_format($l->price,2) }}</td><td class="n" data-label="الخصم">{{ number_format($l->discount,2) }}</td><td class="n" data-label="الإجمالي">{{ number_format($l->total(),2) }}</td></tr>@endforeach
<tr class="sum"><td colspan="3">خصم الفاتورة {{ number_format($invoice->discount,2) }}</td><td>الإجمالي</td><td class="n">{{ number_format($invoice->total(),2) }}</td></tr></table></div>@endif
</div>
@can('activity_logs.view')<div class="card"><h3>سجل العمليات</h3><table><tr><th>العملية</th><th>المستخدم</th><th>الوقت</th><th>ملاحظة</th></tr>@foreach($logs as $l)<tr><td>{{ $l->action }}</td><td>{{ $l->user?->name }}</td><td>{{ $l->created_at->format('d/m/Y H:i') }}</td><td>{{ $l->note }}</td></tr>@endforeach</table></div>@endcan
@can($permissionPrefix.'.delete')@if($invoice->status==='posted')<form class="card noprint" method="post" action="{{ route('invoices.cancel',$invoice) }}" onsubmit="return confirm('تأكيد الإلغاء؟')">@csrf<h3>إلغاء المستند</h3>
<label>سبب الإلغاء<input name="reason" required></label><button class="btn red">إلغاء المستند</button></form>@else<div class="err">سبب الإلغاء: {{ $invoice->cancel_reason }}</div>@endif
@endcan
@endsection
