@extends('pdf.layout')

@section('title', 'حركة الصنف '.$data['item']->name)

@section('header')
<div class="item-header">
    <div>
        <table class="item-brand" dir="rtl">
            <tr>
                <td class="item-brand-logo"><x-application-logo variant="pdf" /></td>
                <td>
                    <strong class="item-company">شركة الغربية للدواجن</strong>
                    <h1>حركة صنف</h1>
                </td>
            </tr>
        </table>
    </div>
    <div class="item-meta">
        <strong>{{ $data['item']->name }}</strong>
        <span>الكود: {{ $data['item']->code }} | الوحدة: {{ $data['item']->unit }}</span>
        <span>الفترة: {{ \Carbon\Carbon::parse($data['from'])->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($data['to'])->format('d/m/Y') }}</span>
        <span>المخزن: {{ $data['warehouse']?->name ?? 'كل المخازن' }}</span>
    </div>
</div>
@endsection

@section('content')
@php
    $num = fn ($amount, $digits = 2) => rtrim(rtrim(number_format((float) $amount, $digits, '.', ','), '0'), '.');
    $qty = fn ($amount) => rtrim(rtrim(number_format((float) $amount, 3, '.', ','), '0'), '.') ?: '0';
@endphp
<style>
    .item-header { width: 100%; margin-bottom: 10px; padding: 8px 10px; border-bottom: 2px solid #195448; }
    .item-brand { border: 0; width: 100%; }
    .item-brand td { border: 0; padding: 0; vertical-align: middle; }
    .item-brand-logo { width: 44px; text-align: center; }
    .item-brand-logo svg { width: 36px; height: 36px; display: block; margin: 0 auto; }
    .item-company { color: #167d69; font-size: 13pt; }
    .item-header h1 { margin: 3px 0 0; font-size: 16pt; }
    .item-meta { margin-top: 6px; color: #40564e; font-size: 9pt; }
    .item-meta span { margin-left: 14px; }
    .item-summary { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin-bottom: 9px; }
    .item-summary td { width: 33.333%; padding: 6px; border: 1px solid #cbd9d2; background: #f5f8f6; text-align: center; }
    .item-summary span { display: block; color: #60736c; font-size: 8pt; }
    .item-summary strong { display: block; margin-top: 3px; color: #195448; font-size: 10pt; }
    .item-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .item-table th, .item-table td { padding: 5px 3px; border: 1px solid #d5dfda; font-size: 7.5pt; vertical-align: middle; }
    .item-table th { background: #eaf3ef; color: #195448; font-weight: bold; }
    .item-table .numeric { text-align: center; direction: ltr; white-space: nowrap; }
    .item-table .cancelled { color: #a33b34; }
    .item-table .empty { padding: 14px; text-align: center; color: #60736c; }
    .item-ending { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin-top: 10px; }
    .item-ending td { width: 50%; padding: 8px; border: 1px solid #b8c8c1; background: #edf7f3; text-align: center; }
    .item-ending span { display: block; color: #60736c; font-size: 9pt; }
    .item-ending strong { display: block; margin-top: 3px; color: #195448; font-size: 12pt; }
</style>

<table class="item-summary">
    <tr>
        <td><span>رصيد أول المدة</span><strong>{{ $qty($data['open']) }}</strong></td>
        <td><span>إجمالي الوارد</span><strong>{{ $qty($data['in']) }} / {{ $num($data['in_value']) }}</strong></td>
        <td><span>إجمالي الصادر</span><strong>{{ $qty($data['out']) }} / {{ $num($data['out_value']) }}</strong></td>
    </tr>
</table>

<table class="item-table">
    <thead>
        <tr>
            <th>التاريخ</th><th>المستند / الرقم</th><th>المخزن</th><th>الطرف (المورد / العميل)</th>
            <th>وارد</th><th>صادر</th><th>السعر</th><th>الخصم</th><th>الإجمالي</th>
        </tr>
    </thead>
    <tbody>
        @php $lastMovementSection = null; @endphp
        @forelse($data['rows'] as $row)
            @if($lastMovementSection !== $row['section'])
                <tr><th colspan="9">{{ $row['section'] }}</th></tr>
                @php $lastMovementSection = $row['section']; @endphp
            @endif
            <tr nobr="true" class="{{ $row['status'] ? 'cancelled' : '' }}">
                <td class="numeric">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}@if($row['status'])<br>{{ $row['status'] }}@endif</td>
                <td>{{ $row['kind'] }}<br>{{ $row['ref'] ? 'رقم '.$row['ref'] : '—' }}@if($row['ref_no'])<br>مرجع: {{ $row['ref_no'] }}@endif @if($row['notes'])<br>{{ $row['notes'] }}@endif</td>
                <td>{{ $row['warehouse'] ?: '—' }}</td>
                <td>{{ $row['party'] ?: '—' }}</td>
                <td class="numeric">{{ $row['in'] ? $qty($row['in']) : '—' }}</td>
                <td class="numeric">{{ $row['out'] ? $qty($row['out']) : '—' }}</td>
                <td class="numeric">{{ $num($row['price'], 4) }}</td>
                <td class="numeric">{{ $row['discount'] ? $num($row['discount']) : '—' }}</td>
                <td class="numeric">{{ $num($row['total']) }}</td>
            </tr>
        @empty
            <tr><td class="empty" colspan="9">لا توجد حركات للصنف خلال الفترة المحددة.</td></tr>
        @endforelse
    </tbody>
</table>
<table class="item-ending" nobr="true">
    <tr>
        <td><span>الرصيد آخر المدة</span><strong>{{ $qty($data['close']) }} {{ $data['item']->unit }}</strong></td>
        <td><span>الرصيد المتاح الآن</span><strong>{{ $qty($data['available']) }} {{ $data['item']->unit }}</strong></td>
    </tr>
</table>
@endsection
