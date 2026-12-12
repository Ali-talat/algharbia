@extends('layouts.app')
@section('content')
<div class="top items-page-heading">
    <div>
        <h2>الأصناف</h2>
        <p class="muted">إدارة الأصناف ومتابعة كمياتها المتاحة في المخازن.</p>
    </div>
    <span class="badge">{{ $items->count() }} صنف</span>
</div>

@can('products.create')
<form class="card items-add-form" method="post" action="{{ route('items.store') }}">
    @csrf
    <div class="items-form-heading">
        <div>
            <h3>إضافة صنف جديد</h3>
            <p class="muted">اختر المخزن الذي سيُسجّل فيه الصنف. يبدأ رصيده بصفر ويتغير مع حركات المخزون.</p>
        </div>
    </div>
    <div class="grid">
        <label>اسم الصنف
            <input name="name" value="{{ old('name') }}" placeholder="اكتب اسم الصنف" required>
        </label>
        <label>الفئة
            <input name="category" value="{{ old('category', 'خامات أعلاف') }}" placeholder="مثال: خامات أعلاف">
        </label>
        <label>الوحدة
            <input name="unit" value="{{ old('unit', 'كجم') }}" placeholder="مثال: كجم" required>
        </label>
        <label>حد الطلب
            <input type="number" step="0.001" min="0" name="min_qty" value="{{ old('min_qty', '0') }}">
        </label>
        <label>المخزن
            <select name="warehouse_id" required>
                <option value="">اختر المخزن</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </label>
    </div>
    @if($warehouses->isEmpty())
        <p class="err items-no-warehouse">لا توجد مخازن متاحة لإضافة الصنف. أضف مخزنًا أولًا.</p>
    @endif
    <div class="items-form-actions">
        <button class="btn" type="submit" @disabled($warehouses->isEmpty())>حفظ الصنف</button>
    </div>
</form>
@endcan

<div class="card items-list-card">
    <div class="items-list-heading">
        <div>
            <h3>قائمة الأصناف</h3>
            <p class="muted">الرصيد المعروض هو مجموع الكميات المتاحة في المخازن.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="items-table">
            <thead>
                <tr>
                    <th>الكود</th>
                    <th>اسم الصنف</th>
                    <th>الفئة</th>
                    <th>الوحدة</th>
                    <th class="n">الرصيد المتاح</th>
                    <th class="n">حد الطلب</th>
                    <th>الحركة</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td><span class="items-code">{{ $item->code }}</span></td>
                        <td class="items-name">{{ $item->name }}</td>
                        <td>{{ $item->category ?: '—' }}</td>
                        <td>{{ $item->unit }}</td>
                        <td class="n items-quantity">{{ rtrim(rtrim(number_format($item->total_qty, 3, '.', ','), '0'), '.') }}</td>
                        <td class="n">{{ rtrim(rtrim(number_format((float) $item->min_qty, 3, '.', ','), '0'), '.') }}</td>
                        <td>
                            <a class="btn light sm" href="{{ route('reports.show', 'item_card') }}?run=1&item_id={{ $item->id }}&from={{ now()->startOfYear()->toDateString() }}&to={{ now()->toDateString() }}">حركة الصنف</a>
                        </td>
                    </tr>
                @empty
                    <tr><td class="items-empty" colspan="7">لا توجد أصناف مسجلة حتى الآن.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
