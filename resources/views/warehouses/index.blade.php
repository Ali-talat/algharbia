@extends('layouts.app')
@section('content')
<h2>المخازن</h2>
<div class="card"><table><tr><th>الكود</th><th>المخزن</th><th>الموقع</th><th>النوع</th></tr>
@foreach($warehouses as $w)<tr><td>{{ $w->code }}</td><td>{{ $w->name }}</td><td>{{ $w->location }}</td><td>{!! $w->is_trade ? '<span class="badge warn">نشاط تجاري — رصيده دائمًا صفر</span>' : 'عادي' !!}</td></tr>@endforeach</table></div>
@can('warehouses.create')
<form class="card warehouse-create-form" method="post" action="{{ route('warehouses.store') }}">@csrf<h3>إضافة مخزن جديد</h3><div class="grid"><label>الاسم<input name="name" required></label><label>الموقع<input name="location"></label>
<label><input type="checkbox" name="is_trade" value="1" style="min-width:auto;display:inline"> مخزن النشاط التجاري (يشتري ويبيع في نفس الوقت)</label></div><button class="btn warehouse-create-button" type="submit"><span aria-hidden="true">+</span> إضافة مخزن جديد</button></form>
@endcan
@endsection
