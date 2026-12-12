@extends('pdf.layout')

@section('title', $title)

@section('content')
@php
    $payments = ['credit' => 'آجل', 'cash' => 'نقدي', 'partial' => 'جزئي'];
    $total = $invoices->sum(fn ($invoice) => $invoice->total());
    $paid = $invoices->sum(fn ($invoice) => (float) $invoice->paid_amount);
@endphp
<p>عدد الفواتير: {{ $invoices->count() }}@if($q !== '') — البحث: {{ $q }}@endif</p>
<table>
    <thead>
        <tr><th>الرقم</th><th>التاريخ</th><th>{{ $side === 'sales' ? 'العميل' : 'المورد' }}</th><th>المخزن</th><th>طريقة الدفع</th><th>الإجمالي</th><th>المدفوع</th><th>الحالة</th></tr>
    </thead>
    <tbody>
        @foreach($invoices as $invoice)
            <tr>
                <td class="number">{{ $invoice->no }}</td>
                <td class="number">{{ $invoice->date->format('d/m/Y') }}</td>
                <td>{{ $invoice->party->name }}</td>
                <td>{{ $invoice->warehouse?->name ?? '—' }}</td>
                <td>{{ $payments[$invoice->payment_type] ?? '—' }}</td>
                <td class="number">{{ number_format($invoice->total(), 2) }}</td>
                <td class="number">{{ number_format((float) $invoice->paid_amount, 2) }}</td>
                <td>{{ $invoice->status === 'cancelled' ? 'ملغاة' : 'مرحّلة' }}</td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="5">الإجمالي</td><td class="number">{{ number_format($total, 2) }}</td><td class="number">{{ number_format($paid, 2) }}</td><td></td></tr>
    </tbody>
</table>
@endsection
