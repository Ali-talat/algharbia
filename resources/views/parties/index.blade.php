@extends('layouts.app')
@section('content')
<h2>العملاء والموردون</h2>
<form class="card party-search-form" method="get">
    <input name="q" value="{{ $q }}" placeholder="بحث بالاسم أو الكود">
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
                    <tr><td class="party-empty" colspan="7">لا يوجد عملاء أو موردون مطابقون للبحث.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $parties])
</section>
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
    <button class="btn" type="submit">حفظ</button>
</form>
@endcan
@endsection
