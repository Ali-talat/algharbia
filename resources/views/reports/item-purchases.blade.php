@extends('layouts.app')
@section('title', 'مشتريات الشهر')
@section('content')
@php
    $amount = fn ($value) => number_format((float) $value, 2, '.', ',');
    $quantity = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, '.', ','), '0'), '.') ?: '0';
@endphp
<div class="top">
    <h2>مشتريات الشهر</h2>
    <div><a class="btn light" href="{{ route('dashboard') }}">لوحة التحكم</a></div>
</div>
@if($errors->any())<div class="err" role="alert">{{ $errors->first() }}</div>@endif
<form class="card item-report-filter" method="get">
    <input type="hidden" name="run" value="1">
    <div class="grid">
        @include('reports.partials.item-selector', ['selectorId' => 'purchases-item-selector', 'items' => $items, 'selectedItem' => $selectedItem, 'includeAll' => true])
        <label>المخزن
            <select name="warehouse_id">
                <option value="">كل المخازن</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((string) $warehouseId === (string) $warehouse->id)>{{ $warehouse->name }} ({{ $warehouse->code }})</option>
                @endforeach
            </select>
        </label>
        <label>من تاريخ<input type="date" name="from" lang="ar" dir="ltr" value="{{ $from }}" required></label>
        <label>إلى تاريخ<input type="date" name="to" lang="ar" dir="ltr" value="{{ $to }}" required></label>
    </div>
    <button class="btn item-report-preview-button" type="submit">عرض المشتريات</button>
</form>

@if($run && $data)
    <div class="item-card-heading">
        <div>
            <span>تقرير المشتريات</span>
            <h3>{{ $selectedItem ? $selectedItem->name.' ('.$selectedItem->code.')' : 'كل الأصناف' }}</h3>
            <p>{{ $data['warehouse']?->name ?? 'كل المخازن' }}</p>
        </div>
        <div class="item-card-period">
            <span>الفترة</span>
            <strong>{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</strong>
        </div>
    </div>
    <div class="item-card-summary item-report-summary">
        <div><span>عدد الفواتير</span><strong>{{ $data['invoice_count'] }}</strong></div>
        <div><span>كمية المشتريات</span><strong>{{ $quantity($data['normal_quantity']) }}</strong></div>
        <div><span>كمية المردود</span><strong>{{ $quantity($data['return_quantity']) }}</strong></div>
        <div><span>صافي الكمية</span><strong>{{ $quantity($data['net_quantity']) }}</strong></div>
        <div><span>إجمالي المشتريات بعد الخصم</span><strong>{{ $amount($data['normal_total']) }}</strong><small>ج.م</small></div>
        <div><span>قيمة مردود المشتريات</span><strong>{{ $amount($data['return_total']) }}</strong><small>ج.م</small></div>
        <div><span>صافي المشتريات</span><strong>{{ $amount($data['net_total']) }}</strong><small>ج.م</small></div>
    </div>
    <div class="card item-movement-card">
        <div class="table-wrap">
            <table class="item-movement-table">
                <thead><tr><th>التاريخ</th><th>رقم المستند</th><th>النوع</th><th>الصنف</th><th>المورد</th><th>المخزن</th><th class="n">الكمية</th><th class="n">السعر</th><th class="n">خصم الصنف</th><th class="n">خصم الفاتورة</th><th class="n">صافي القيمة</th></tr></thead>
                <tbody>
                @forelse($data['rows'] as $row)
                    <tr @class(['item-report-return' => $row['is_return']])>
                        <td>{{ $row['invoice']->date->format('d/m/Y') }}</td>
                        <td>{{ $row['invoice']->no }}</td>
                        <td>{{ $row['kind'] }}</td>
                        <td>{{ $row['item']?->name }} ({{ $row['item']?->code }})</td>
                        <td>{{ $row['invoice']->party?->name }}</td>
                        <td>{{ $row['invoice']->warehouse?->name ?? '—' }}</td>
                        <td class="n">{{ $quantity($row['quantity']) }}</td>
                        <td class="n">{{ $amount($row['price']) }}</td>
                        <td class="n">{{ $amount($row['line_discount']) }}</td>
                        <td class="n">{{ $amount($row['invoice_discount']) }}</td>
                        <td class="n">{{ $amount($row['net']) }}</td>
                    </tr>
                @empty
                    <tr><td class="item-movement-empty" colspan="11">لا توجد مشتريات أو مردودات خلال هذه الفترة.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
