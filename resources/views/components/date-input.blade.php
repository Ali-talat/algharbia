@props(['name' => null, 'value' => '', 'required' => false])

@php
    $rawValue = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value;
    $isoValue = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawValue) ? $rawValue : '';
    $displayValue = $isoValue ? substr($isoValue, 8, 2).'/'.substr($isoValue, 5, 2).'/'.substr($isoValue, 0, 4) : '';
@endphp

<span class="date-field" data-date-field>
    <input type="hidden" @if($name) name="{{ $name }}" @endif value="{{ $isoValue }}" data-date-iso {{ $attributes }}>
    <input type="text" data-date-display value="{{ $displayValue }}" inputmode="text" placeholder="DD/MM/YYYY" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" autocomplete="off" aria-label="التاريخ بصيغة يوم/شهر/سنة" @if($required) required @endif>
    <span class="date-field-calendar">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path><path d="M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"></path></svg>
        <input type="date" data-date-picker aria-label="اختيار التاريخ من التقويم" value="{{ $isoValue }}">
    </span>
</span>