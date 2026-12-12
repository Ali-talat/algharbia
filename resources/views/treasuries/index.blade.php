@extends('layouts.app')
@section('content')
<h2>الخزائن والبنوك</h2>
<div class="card"><table><tr><th>الكود</th><th>الاسم</th><th>النوع</th><th class="n">الرصيد الافتتاحي</th><th class="n">الرصيد الحالي</th><th></th></tr>
@foreach($treasuries as $t)<tr><td>{{ $t->code }}</td><td>{{ $t->name }}</td><td>{{ $t->kind==='bank'?'حساب بنكي':'خزينة نقدية' }}</td><td class="n">{{ number_format($t->opening_balance,2) }}</td><td class="n">{{ number_format($t->balance(),2) }}</td>
<td><a href="{{ route('reports.show','treasury_statement') }}?run=1&treasury_id={{ $t->id }}&from={{ now()->startOfYear()->toDateString() }}&to={{ now()->toDateString() }}">كشف الحركة</a></td></tr>@endforeach</table></div>
@can('treasuries.create')
<form class="card treasury-create-form" method="post" action="{{ route('treasuries.store') }}">@csrf<h3>إضافة خزينة جديدة</h3><div class="grid"><label>الاسم<input name="name" required></label>
<label>النوع<select name="kind"><option value="cash">خزينة نقدية</option><option value="bank">حساب بنكي</option></select></label><label>الرصيد الافتتاحي<input type="number" step="0.01" name="opening_balance" value="0"></label></div><button class="btn treasury-create-button" type="submit"><span aria-hidden="true">+</span> إضافة خزينة جديدة</button></form>
@endcan
@endsection
