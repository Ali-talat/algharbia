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
        <div class="items-list-title-and-search">
            <div>
                <h3>قائمة الأصناف</h3>
            </div>
            <form class="items-search-filter party-combobox" id="items-search-combobox" method="get" action="{{ route('items') }}">
                <input id="items-search" name="q" value="{{ $q }}" placeholder="بحث بالاسم أو الكود" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="items-search-options">
                <div class="party-options" id="items-search-options" role="listbox" hidden></div>
                @if($selectedWarehouseId)
                    <input type="hidden" name="warehouse_id" value="{{ $selectedWarehouseId }}">
                @endif
                <button class="btn light sm" type="submit">بحث</button>
            </form>
        </div>
        <form class="items-list-filter" method="get" action="{{ route('items') }}">
            <div class="items-warehouse-filter">
                <label for="items-warehouse">عرض أصناف</label>
                <select id="items-warehouse" name="warehouse_id">
                    <option value="">كل المخازن</option>
                    @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($selectedWarehouseId === $warehouse->id)>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>
            @if($q !== '')
                <input type="hidden" name="q" value="{{ $q }}">
            @endif
            <button class="btn light sm" type="submit">عرض</button>
        </form>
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
@push('scripts')
<script>
(() => {
    const combobox = document.getElementById('items-search-combobox');
    if (!combobox) return;

    const input = document.getElementById('items-search');
    const options = document.getElementById('items-search-options');
    const form = combobox;
    const items = @json($itemSuggestions);
    let activeIndex = -1;
    let matches = [];

    const closeOptions = () => {
        options.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    };

    const render = () => {
        const query = input.value.trim().toLocaleLowerCase();
        matches = items.filter(item =>
            !query || (item.name + ' ' + item.code).toLocaleLowerCase().includes(query)
        ).slice(0, 40);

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
                const name = document.createElement('span');
                name.className = 'party-name';
                name.textContent = item.name;
                const code = document.createElement('span');
                code.className = 'party-code';
                code.textContent = item.code;
                button.append(name, code);
                button.addEventListener('mousedown', event => {
                    event.preventDefault();
                    input.value = item.name;
                    closeOptions();
                    form.submit();
                });
                options.appendChild(button);
            });
        }

        options.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    input.addEventListener('focus', render);
    input.addEventListener('input', render);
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
            input.value = matches[activeIndex].name;
            closeOptions();
            form.submit();
        } else if (event.key === 'Escape') {
            closeOptions();
        }
    });
    document.addEventListener('click', event => {
        if (!combobox.contains(event.target)) closeOptions();
    });
})();
</script>
@endpush
@endsection
