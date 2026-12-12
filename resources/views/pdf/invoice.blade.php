@extends('pdf.layout')

@section('title', $invoice->title())

@section('content')
@php
    $payments = ['credit' => 'آجل', 'cash' => 'نقدي', 'partial' => 'جزئي'];
    $status = $invoice->status === 'cancelled' ? 'ملغاة' : 'مرحّلة';
@endphp
<table>
    <tr>
        <th>الطرف</th><td>{{ $invoice->party->name }}</td>
        <th>التاريخ</th><td>{{ $invoice->date->format('d/m/Y') }}</td>
    </tr>
    <tr>
        <th>الحالة</th><td>{{ $status }}</td>
        <th>المخزن</th><td>{{ $invoice->warehouse?->name ?? '—' }}</td>
    </tr>
    <tr>
        <th>طريقة الدفع</th><td>{{ $payments[$invoice->payment_type] ?? '—' }}</td>
        <th>الخزينة</th><td>{{ $invoice->treasury?->name ?? '—' }}</td>
    </tr>
    @if($invoice->ref_no)
        <tr><th>الرقم المرجعي</th><td colspan="3">{{ $invoice->ref_no }}</td></tr>
    @endif
</table>

    @if(trim((string)$invoice->description)!=='')
        <h3>البيان / التفاصيل</h3>
        <p style="white-space:pre-wrap">{{ $invoice->description }}</p>
    @endif

@if($invoice->isNote())
    <h3>تفاصيل الإشعار</h3>
    <table>
        <tr><th>المبلغ</th><td>{{ number_format((float) $invoice->amount, 2) }}</td></tr>
        <tr><th>السبب</th><td>{{ $invoice->reason }}</td></tr>
    </table>
@else
    <h3>الأصناف</h3>
    <table>
        <thead>
            <tr><th>الصنف</th><th>الكود</th><th>الكمية</th><th>السعر</th><th>الخصم</th><th>الإجمالي</th></tr>
        </thead>
        <tbody>
            @foreach($invoice->lines as $line)
                <tr>
                    <td>{{ $line->item->name }}</td>
                    <td class="number">{{ $line->item->code }}</td>
                    <td class="number">{{ rtrim(rtrim(number_format((float) $line->qty, 3), '0'), '.') }}</td>
                    <td class="number">{{ number_format((float) $line->price, 2) }}</td>
                    <td class="number">{{ number_format((float) $line->discount, 2) }}</td>
                    <td class="number">{{ number_format($line->total(), 2) }}</td>
                </tr>
            @endforeach
            <tr><td colspan="4"></td><th>خصم الفاتورة</th><td class="number">{{ number_format((float) $invoice->discount, 2) }}</td></tr>
            <tr class="total"><td colspan="4"></td><th>الإجمالي</th><td class="number">{{ number_format($invoice->total(), 2) }}</td></tr>
        </tbody>
    </table>
    @if((float) $invoice->paid_amount > 0)
        <p>المبلغ المدفوع: {{ number_format((float) $invoice->paid_amount, 2) }}</p>
    @endif
@endif

@if($invoice->status === 'cancelled' && $invoice->cancel_reason)
    <p>سبب الإلغاء: {{ $invoice->cancel_reason }}</p>
@endif
@endsection
