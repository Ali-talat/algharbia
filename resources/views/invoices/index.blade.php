@extends('layouts.app')
@section('content')
@php $T = \App\Models\Invoice::TYPES; @endphp
<div class="top invoice-page-heading invoice-page-heading--{{ $side }}">
    <h2>{{ $unpriced ? ($side === 'sales' ? 'فواتير المبيعات غير المسعرة' : 'فواتير المشتريات غير المسعرة') : ($side === 'sales' ? 'فواتير المبيعات' : 'فواتير المشتريات') }}</h2>
    <div class="noprint">
        @can($side === 'sales' ? 'sales.view' : 'purchases.view')
            <a class="btn light" href="{{ route('invoices.export-list', ['side' => $side, 'type' => $type, 'q' => $q, 'unpriced' => $unpriced ? 1 : null, 'from' => $from, 'to' => $to, 'warehouse_id' => $warehouseId]) }}">تنزيل PDF</a>
        @endcan
        @can($side === 'sales' ? 'sales.create' : 'purchases.create')
            <a class="btn" href="{{ route('invoices.create', $type) }}">+ {{ $T[$type]['one'] }} جديد</a>
        @endcan
    </div>
</div>
<div class="tabs invoice-tabs invoice-tabs--{{ $side }}">
    @foreach($types as $t)
        <a class="{{ $t === $type ? 'on' : '' }}" href="{{ route('invoices.index', ['side' => $side, 'type' => $t, 'q' => $q ?: null, 'unpriced' => $unpriced ? 1 : null, 'from' => $from, 'to' => $to, 'warehouse_id' => $warehouseId]) }}">{{ $T[$t]['list'] }}</a>
    @endforeach
</div>
<form class="card invoice-search-form {{ $unpriced ? 'invoice-search-form--unpriced' : '' }}" method="get">
    <input type="hidden" name="type" value="{{ $type }}">
    @if($unpriced)<input type="hidden" name="unpriced" value="1">@endif
    <label>من تاريخ<x-date-input name="from" :value="$from" /></label>
    <label>إلى تاريخ<x-date-input name="to" :value="$to" /></label>
    <label>المخزن
        <select name="warehouse_id">
            <option value="">جميع المخازن</option>
            @foreach($warehouses as $warehouse)
                <option value="{{ $warehouse->id }}" @selected((int) $warehouseId === (int) $warehouse->id)>{{ $warehouse->name }}</option>
            @endforeach
        </select>
    </label>
    <input name="q" value="{{ $q }}" placeholder="بحث برقم المستند أو اسم / كود الطرف">
    <button class="btn light" type="submit">تطبيق</button>
</form>
<section class="card invoice-list-card invoice-list--{{ $side }}">
    <div class="invoice-table-wrap">
        <table class="invoice-list-table">
            <thead>
                <tr>
                    <th>الرقم</th><th>التاريخ</th><th>{{ $side === 'sales' ? 'العميل' : 'المورد' }}</th>
                    <th>المخزن</th><th class="n">الإجمالي</th><th>الدفع</th><th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @forelse($list as $i)
                    <tr class="clickrow" data-open-document="invoice" data-document-id="{{ $i->id }}">
                        <td>{{ $i->no }}</td>
                        <td>{{ $i->date->format('d/m/Y') }}</td>
                        <td>{{ $i->party->name }}</td>
                        <td>{{ $i->warehouse?->name ?? '—' }}</td>
                        <td class="n">{{ number_format($i->total(), 2) }}</td>
                        <td>{{ ['credit' => 'آجل', 'cash' => 'نقدي', 'partial' => 'جزئي'][$i->payment_type] }}</td>
                        <td>{!! $i->status === 'cancelled' ? '<span class="badge off">ملغاة</span>' : '<span class="badge">مرحّلة</span>' !!}</td>
                    </tr>
                @empty
                    <tr><td class="invoice-empty" colspan="7">لا توجد فواتير مطابقة للبحث.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $list])
</section>
@endsection
