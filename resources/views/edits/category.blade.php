@extends('layouts.app')
@section('title', 'أضف التعديلات اللازمة')
@section('content')
<div class="top">
    <div>
        <h2>أضف التعديلات اللازمة</h2>
        <p class="muted">{{ $category['title'] }} — ابحث عن السجل ثم اختره لتعديل اسمه.</p>
    </div>
    <a class="btn light" href="{{ route('edits.index') }}">العودة للأقسام</a>
</div>

<section class="card edit-workflow-card">
    <form method="get" action="{{ route('edits.category', $type) }}" class="edit-search-form">
        <label for="edit-search">ابحث بالاسم أو الكود</label>
        <div class="edit-search-controls">
            <input id="edit-search" type="search" name="q" value="{{ $q }}" placeholder="اكتب الاسم أو الكود" required>
            <button class="btn" type="submit">بحث</button>
        </div>
    </form>

    @if($q !== '')
        @if($records->isNotEmpty())
            <form method="get" action="{{ route('edits.category', $type) }}" class="edit-select-form">
                <input type="hidden" name="q" value="{{ $q }}">
                <label for="edit-record">اختر السجل الذي تريد تعديله</label>
                <div class="edit-search-controls">
                    <select id="edit-record" name="record_id" required>
                        <option value="">— اختر —</option>
                        @foreach($records as $record)
                            <option value="{{ $record->getKey() }}" @selected((string) request('record_id') === (string) $record->getKey())>
                                {{ $record->name }} ({{ $record->code }})
                            </option>
                        @endforeach
                    </select>
                    <button class="btn light" type="submit">اختيار</button>
                </div>
            </form>
        @else
            <p class="edit-empty">لا توجد نتائج مطابقة لبحثك.</p>
        @endif
    @endif

    @if($selected)
        <form method="post" action="{{ route('edits.update', $type) }}" class="edit-name-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="record_id" value="{{ $selected->getKey() }}">
            <p class="muted">الاسم الحالي: <strong>{{ $selected->name }}</strong></p>
            <label for="new-name">الاسم الجديد</label>
            <input id="new-name" type="text" name="name" value="{{ old('name') }}" placeholder="اكتب الاسم الجديد" maxlength="{{ $category['max'] }}" required>
            <button class="btn" type="submit">حفظ التعديل</button>
        </form>
    @endif
</section>
@endsection
