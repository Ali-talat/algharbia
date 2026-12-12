@extends('layouts.app')
@section('title', 'التعديلات')
@section('content')
<div class="top">
    <div>
        <h2>التعديلات</h2>
        <p class="muted">اختر القسم الذي تريد تعديل اسمه.</p>
    </div>
</div>

<div class="edit-category-grid">
    @foreach($categories as $type => $category)
        <a class="edit-category-card" href="{{ route('edits.category', $type) }}">
            <span class="edit-category-mark">{{ mb_substr($category['title'], 0, 1) }}</span>
            <span class="edit-category-copy">
                <strong>{{ $category['title'] }}</strong>
                <small>{{ $category['description'] }}</small>
            </span>
            <span class="edit-category-arrow" aria-hidden="true">←</span>
        </a>
    @endforeach
</div>
@endsection
