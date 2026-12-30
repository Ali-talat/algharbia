@extends('layouts.app')
@section('content')
<h2>العملاء والموردون</h2>
@can('parties.create')
<form class="card party-create-form" method="post" action="{{ route('parties.store') }}">
    @csrf
    <h3>إضافة عميل / مورد</h3>
    <div class="grid">
        <label>الاسم<input name="name" required></label>
        <label>الهاتف<input name="phone"></label>
        <label>العنوان<input name="address"></label>
        <label>الرصيد الافتتاحي (موجب = مدين، سالب = دائن)<input type="number" step="0.01" name="opening_balance" value="0"></label>
    </div>
    <button class="btn party-save-button" type="submit"><span aria-hidden="true">+</span> حفظ</button>
</form>
@endcan
<form class="card party-search-form" method="get">
    <div class="party-search-wrap party-list-search-wrap">
        <input id="party-list-search-input" name="q" value="{{ $q }}" placeholder="بحث بالاسم أو الكود" autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="party-list-search-results" aria-expanded="false">
        <div class="party-search-results" id="party-list-search-results" role="listbox" hidden></div>
    </div>
    <select name="balance" aria-label="تصفية حسب الرصيد">
        <option value="all" @selected($balanceView === 'all')>كل العملاء والموردين</option>
        <option value="debtors" @selected($balanceView === 'debtors')>المدينون</option>
        <option value="creditors" @selected($balanceView === 'creditors')>الدائنون</option>
    </select>
    <button class="btn light" type="submit">بحث</button>
</form>
<section class="card party-list-card">
    <div class="party-table-wrap">
        <table class="party-list-table">
            <thead>
                <tr>
                    <th>الكود</th><th>الاسم</th><th>العنوان</th><th class="n">الرصيد الافتتاحي</th>
                    <th class="n">الرصيد الحالي</th><th>الحالة</th><th>كشف الحساب</th>
                </tr>
            </thead>
            <tbody>
                @forelse($parties as $p)
                    <tr>
                        <td>{{ $p->code }}</td>
                        <td class="party-list-name">{{ $p->name }}</td>
                        <td>{{ $p->address ?: '—' }}</td>
                        <td class="n">{{ number_format($p->opening_balance, 2) }}</td>
                        <td class="n party-balance-cell"><span class="party-balance-value {{ $p->live > 0 ? 'party-balance--debit' : ($p->live < 0 ? 'party-balance--credit' : '') }}">{{ number_format(abs($p->live), 2) }}</span> <small class="party-balance-status {{ $p->live > 0 ? 'party-balance--debit' : ($p->live < 0 ? 'party-balance--credit' : '') }}">{{ $p->live > 0 ? 'مدين' : ($p->live < 0 ? 'دائن' : '') }}</small></td>
                        <td>{!! $p->active ? '<span class="badge">نشط</span>' : '<span class="badge off">موقوف</span>' !!}</td>
                        <td>
                            <a class="party-statement-link" href="{{ route('reports.show', 'party_statement') }}?run=1&amp;party_id={{ $p->id }}&amp;from={{ now()->startOfYear()->toDateString() }}&amp;to={{ now()->toDateString() }}">عرض الكشف</a>
                        </td>
                    </tr>
                @empty
                    <tr><td class="party-empty" colspan="7">لا توجد نتائج مطابقة للبحث والتصفية.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $parties])
</section>
@endsection
@push('scripts')
<script>
(() => {
    const form = document.querySelector('.party-search-form');
    if (!form) return;

    const input = document.getElementById('party-list-search-input');
    const results = document.getElementById('party-list-search-results');
    const url = @json(route('search.party.suggestions'));
    let timer;
    let requestId = 0;
    let activeIndex = -1;
    let matches = [];

    const closeResults = () => {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    };

    const chooseParty = party => {
        input.value = party.name;
        closeResults();
        form.requestSubmit();
    };

    const render = () => {
        results.innerHTML = '';
        activeIndex = -1;

        if (!matches.length) {
            results.innerHTML = '<div class="party-search-empty">لا توجد نتائج مطابقة</div>';
            results.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            return;
        }

        matches.forEach(party => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'party-search-option';
            option.setAttribute('role', 'option');
            option.innerHTML = '<span class="party-name"></span><span class="party-code"></span>';
            option.querySelector('.party-name').textContent = party.name;
            option.querySelector('.party-code').textContent = party.code;
            option.addEventListener('mousedown', event => event.preventDefault());
            option.addEventListener('click', () => chooseParty(party));
            results.appendChild(option);
        });

        results.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const query = input.value.trim();
        const currentRequest = ++requestId;
        if (!query) {
            matches = [];
            closeResults();
            return;
        }

        timer = setTimeout(async () => {
            try {
                const response = await fetch(url + '?q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json' } });
                if (currentRequest !== requestId) return;
                matches = await response.json();
                render();
            } catch (_) {
                if (currentRequest === requestId) closeResults();
            }
        }, 180);
    });

    input.addEventListener('keydown', event => {
        const options = results.querySelectorAll('.party-search-option');
        if (event.key === 'Escape') {
            closeResults();
            return;
        }
        if (event.key === 'ArrowDown' && options.length) {
            event.preventDefault();
            activeIndex = (activeIndex + 1) % options.length;
        } else if (event.key === 'ArrowUp' && options.length) {
            event.preventDefault();
            activeIndex = (activeIndex - 1 + options.length) % options.length;
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            chooseParty(matches[activeIndex]);
            return;
        } else {
            return;
        }

        options.forEach((option, index) => option.classList.toggle('is-active', index === activeIndex));
        options[activeIndex]?.scrollIntoView({ block: 'nearest' });
    });

    input.addEventListener('blur', () => setTimeout(closeResults, 160));
})();
</script>
@endpush
