@extends('layouts.app')
@section('content')
<h2>التقارير</h2>
<div class="card report-selector-card">
    <label for="report-select">اختر التقرير</label>
    <div class="report-selector">
        <select id="report-select" onchange="if (this.value) window.location.href = this.value">
            <option value="">— اختر التقرير —</option>
            @foreach($groups as $group => $reports)
                <optgroup label="{{ $group }}">
                    @foreach($reports as $key => $title)
                        <option value="{{ route('reports.show', $key) }}">{{ $title }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
</div>
@endsection
