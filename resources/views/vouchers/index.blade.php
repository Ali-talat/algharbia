@extends('layouts.app')
@section('title', $type === 'receipt' ? 'سندات القبض' : 'سندات الصرف')
@section('content')
@livewire('voucher-entry', ['type' => $type, 'mode' => $mode, 'showAll' => $showAll, 'editId' => $editId])
@endsection
