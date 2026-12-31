@extends('layouts.app')
@php
    $voucherTitle = 'سند '.($type === 'receipt' ? 'قبض' : 'صرف').' '.($mode === 'party' ? 'لعميل أو مورد' : 'مصروف');
    $pageTitle = $editId
        ? 'تعديل '.$voucherTitle
        : ($showAll
            ? ($type === 'receipt' ? 'سندات القبض' : 'سندات الصرف')
            : 'إضافة '.$voucherTitle);
@endphp
@section('title', $pageTitle)
@section('content')
@livewire('voucher-entry', ['type' => $type, 'mode' => $mode, 'showAll' => $showAll, 'editId' => $editId])
@endsection
