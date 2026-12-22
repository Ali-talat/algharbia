@extends('pdf.layout')

@section('title', 'كشف حساب '.$statement['party']->name)

@section('header')
@php
    $issuedAt = now();
@endphp
<div class="statement-header">
    <table class="header-table" dir="ltr">
        <tr>
            <td class="company-block" align="center">
                <table class="brand-table" dir="rtl">
                    <tr>
                        <td class="brand-logo" align="center" style="width:44px;"><x-application-logo variant="pdf" /></td>
                        <td class="brand-name" align="right">
                            <div class="report-title" dir="rtl"><strong>كشف حساب</strong></div>
                            <div class="company-name" dir="rtl"><strong>شركة الغربية للدواجن</strong></div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="party-block" bgcolor="#f4f7f6" style="background-color:#f4f7f6;" dir="rtl" align="right">
                <div><strong class="party-label">اسم العميل / المورد:</strong> <strong class="party-name">{{ $statement['party']->name }}</strong></div>
                @if(!empty($statement['party']->code))
                    <div><span class="label">الكود:</span> {{ $statement['party']->code }}</div>
                @endif
                <div><span class="label">فترة الكشف:</span> <span dir="ltr">{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</span></div>
                <div><span class="label">تاريخ الطباعة:</span> <span dir="ltr">{{ $issuedAt->format('d/m/Y H:i') }}</span></div>
            </td>
        </tr>
    </table>
</div>
@endsection

@section('content')
@php
    $num = fn ($amount) => number_format((float) $amount, 2, '.', ',');
    $qty = fn ($amount) => rtrim(rtrim(number_format((float) $amount, 3, '.', ''), '0'), '.') ?: '0';
    $balanceSide = fn ($amount) => $amount > 0 ? 'مدين' : ($amount < 0 ? 'دائن' : 'متوازن');
@endphp
<style>
    .statement-header { margin-bottom: 6px; }
    .header-table { border-collapse: collapse; width: 100%; border: 0; }
        .header-table > tbody > tr > td { border: 0; height: 62px; min-height: 62px; padding: 4px 8px; vertical-align: middle; }
        .company-block { width: 48%; background: #ffffff; color: #167d69; }
        .party-block { width: 52%; background: #f4f7f6; border: 1px solid #dfe7e3; }
        .brand-table { width: auto; margin: 0 auto; border-collapse: collapse; }
        .brand-table td { border: 0; padding: 0; }
        .brand-logo { width: 44px; }
        .brand-logo svg { width: 36px; height: 36px; display: block; margin: 0 auto; }
        .brand-name { width: auto; white-space: nowrap; direction: rtl; }
        .report-title { color: #167d69; font-size: 15pt; font-weight: bold; margin-bottom: 2px; white-space: nowrap; direction: rtl; }
        .company-name { color: #167d69; font-size: 13.5pt; font-weight: bold; line-height: 1.1; white-space: nowrap; direction: rtl; }
        .party-name { color: #167d69; font-size: 12pt; font-weight: bold; }
        .party-label { color: #60736c; font-weight: bold; }
    .party-block div { font-size: 11pt; margin: 1px 0; }
    .label { color: #60736c; font-weight: bold; }
    .summary { border-collapse: separate; border-spacing: 5px 0; width: 100%; margin: 4px 0 10px; }
    .summary td { width: 33.333%; border: 1px solid #b8c8c1; background: #f8faf9; padding: 9px 7px; text-align: center; }
    .summary .summary-label { display: block; color: #60736c; font-size: 9.5pt; margin-bottom: 4px; }
    .summary .summary-value { display: block; color: #195448; font-size: 12pt; font-weight: bold; direction: rtl; }
    .summary .closing { background: #edf7f3; border: 1px solid #b8c8c1; }
    .section-title { margin: 10px 0 5px; color: #195448; font-size: 12.5pt; }
    .statement-table { border-collapse: collapse; width: 100%; table-layout: fixed; margin-bottom: 8px; }
    .statement-table th, .statement-table td { border: 0; border-bottom: 1px solid #dfe7e3; padding: 7px 6px; }
    .statement-table th { background: #edf4f1; color: #195448; font-size: 10.5pt; padding: 8px 6px; }
    .statement-table td { font-size: 10pt; vertical-align: top; }
    .statement-table .amount { text-align: left; direction: ltr; white-space: nowrap; font-size: 10.5pt; }
    .statement-table .date, .statement-table .ref { text-align: center; direction: ltr; }
    .statement-table .details { line-height: 1.35; }
    .statement-table .detail-line { color: #60736c; font-size: 9.5pt; }
    .line-details { border-collapse: collapse; width: 100%; table-layout: fixed; margin: 2px 0; }
    .line-details td, .line-details th { border: 0; border-bottom: 1px solid #edf1ef; padding: 4px 5px; }
    .line-details th { background: #f5f8f7; color: #60736c; font-size: 8.5pt; font-weight: bold; text-align: center; }
    .line-details td { font-size: 9.5pt; color: #2f4740; vertical-align: middle; }
    .line-details .item-name { width: 38%; text-align: right; }
    .line-details .line-qty { width: 16%; text-align: center; direction: ltr; }
    .line-details .line-price { width: 23%; text-align: center; direction: ltr; }
    .line-details .line-total { width: 23%; text-align: center; direction: ltr; font-weight: bold; color: #195448; }
    .statement-table .invoice-notes { display: block; color: #495b55; margin-top: 4px; }
    .statement-table .invoice-row td { border-bottom: 1px solid #cfd8d4; }
    .statement-table .invoice-row:last-child td { border-bottom: 1px solid #cfd8d4; }
    .statement-table .section-total { background: #f4f7f6; font-weight: bold; border-top: 1px solid #b8c8c1; }
    .statement-table .section-total td { border-bottom: 0; }
    .final-totals { margin-top: 10px; border-collapse: separate; border-spacing: 5px 0; }
    .final-totals td { border: 1px solid #b8c8c1; background: #edf7f3; padding: 9px 7px; text-align: center; }
    .voucher-table { border-collapse: collapse; width: 100%; table-layout: fixed; margin-bottom: 9px; }
    .voucher-table th, .voucher-table td { border: 0; border-bottom: 1px solid #dfe7e3; padding: 7px 6px; }
    .voucher-table th { background: #edf4f1; color: #195448; font-size: 10.5pt; }
    .voucher-table td { font-size: 10pt; }
</style>

<table class="summary">
    <tr>
        <td>
            <span class="summary-label">إجمالي المدين</span>
            <span class="summary-value"><span dir="ltr">{{ $num($statement['dr']) }}</span></span>
        </td>
        <td>
            <span class="summary-label">إجمالي الدائن</span>
            <span class="summary-value"><span dir="ltr">{{ $num($statement['cr']) }}</span></span>
        </td>
        <td class="closing">
            <span class="summary-label">الرصيد في نهاية الفترة</span>
            <span class="summary-value"><span dir="ltr">{{ $num(abs($statement['end'])) }}</span> {{ $balanceSide($statement['end']) }}</span>
        </td>
    </tr>
</table>

@php
    $sections = $statement['sections'];
    $invoiceKeys = ['sale', 'purchase', 'sreturn', 'preturn', 'notes'];
    $voucherKeys = ['in', 'out'];
    $usedKeys = [];
@endphp

@foreach($invoiceKeys as $key)
    @if(isset($sections[$key]))
        @php $usedKeys[] = $key; $section = $sections[$key]; @endphp
        <h3 class="section-title">{{ $section['title'] }} - {{ $section['count'] }} حركة</h3>
        <table class="statement-table">
            <colgroup>
                <col style="width: 11%">
                <col style="width: 13%">
                <col style="width: 38%">
                <col style="width: 19%">
                <col style="width: 19%">
            </colgroup>
            <thead>
                <tr><th>التاريخ</th><th>رقم الفاتورة</th><th>تفاصيل الفاتورة</th><th>مدين</th><th>دائن</th></tr>
            </thead>
            <tbody>
                @foreach($section['rows'] as $row)
                    <tr class="invoice-row" nobr="true">
                        <td class="date">{{ \Carbon\Carbon::parse($row['d'])->format('d/m/Y') }}</td>
                        <td class="ref">{{ $row['n'] }}</td>
                        <td class="details">
                            @if(!empty($row['lines']))
                                <table class="line-details" dir="rtl">
                                    <thead>
                                        <tr>
                                            <th class="item-name">الصنف</th>
                                            <th class="line-qty">الكمية</th>
                                            <th class="line-price">السعر</th>
                                            <th class="line-total">الإجمالي</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($row['lines'] as $line)
                                            <tr>
                                                <td class="item-name">{{ $line['name'] }}</td>
                                                <td class="line-qty">{{ $qty($line['qty']) }}</td>
                                                <td class="line-price">{{ $num($line['price']) }}</td>
                                                <td class="line-total">{{ $num($line['total']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <strong>{{ $row['t'] }}</strong>
                                @if(!empty($row['sub']))<br><span class="detail-line">{{ $row['sub'] }}</span>@endif
                            @endif
                            @if(!empty($row['description']))
                                <span class="invoice-notes"><strong>الملاحظات:</strong> {{ $row['description'] }}</span>
                            @endif
                        </td>
                        <td class="amount">{{ $row['dr'] ? $num($row['dr']) : '-' }}</td>
                        <td class="amount">{{ $row['cr'] ? $num($row['cr']) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endforeach

@foreach($voucherKeys as $key)
    @if(isset($sections[$key]))
        @php $usedKeys[] = $key; $section = $sections[$key]; @endphp
        <h3 class="section-title">{{ $section['title'] }} - {{ $section['count'] }} حركة</h3>
        <table class="voucher-table">
            <colgroup>
                <col style="width: 18%">
                <col style="width: 22%">
                <col style="width: 40%">
                <col style="width: 20%">
            </colgroup>
            <thead>
                <tr><th>التاريخ</th><th>رقم المستند</th><th>الخزينة المستلمة / المسحوبة منها</th><th>المبلغ</th></tr>
            </thead>
            <tbody>
                @foreach($section['rows'] as $row)
                    @php
                        $treasuryName = $row['treasury'] ?? '';
                        if (!$treasuryName && !empty($row['sub'])) {
                            $treasuryName = preg_replace('/^(وارد|صادر)\s*::\s*/u', '', (string) $row['sub']);
                        }
                        $voucherAmount = max((float) ($row['dr'] ?? 0), (float) ($row['cr'] ?? 0));
                    @endphp
                    <tr nobr="true">
                        <td class="date">{{ \Carbon\Carbon::parse($row['d'])->format('d/m/Y') }}</td>
                        <td class="ref">{{ $row['n'] }}</td>
                        <td>{{ $treasuryName ?: '-' }}</td>
                        <td class="amount">{{ $voucherAmount ? $num($voucherAmount) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endforeach

@foreach($sections as $key => $section)
    @if(!in_array($key, $usedKeys, true))
        <h3 class="section-title">{{ $section['title'] }} - {{ $section['count'] }} حركة</h3>
        <table class="statement-table">
            <thead>
                <tr><th>التاريخ</th><th>رقم المستند</th><th>البيان والتفاصيل</th><th>مدين</th><th>دائن</th></tr>
            </thead>
            <tbody>
                @foreach($section['rows'] as $row)
                    <tr nobr="true">
                        <td class="date">{{ \Carbon\Carbon::parse($row['d'])->format('d/m/Y') }}</td>
                        <td class="ref">{{ $row['n'] }}</td>
                        <td class="details"><strong>{{ $row['t'] }}</strong>@if(!empty($row['sub']))<br><span class="detail-line">{{ $row['sub'] }}</span>@endif</td>
                        <td class="amount">{{ $row['dr'] ? $num($row['dr']) : '-' }}</td>
                        <td class="amount">{{ $row['cr'] ? $num($row['cr']) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endforeach

<table class="final-totals" nobr="true">
    <tr>
        <td><strong>إجمالي المدين:</strong> <span dir="ltr">{{ $num($statement['dr']) }}</span></td>
        <td><strong>إجمالي الدائن:</strong> <span dir="ltr">{{ $num($statement['cr']) }}</span></td>
        <td><strong>الرصيد النهائي حتى الآن:</strong> <span dir="ltr">{{ $num(abs($statement['current'])) }}</span> {{ $balanceSide($statement['current']) }}</td>
    </tr>
</table>
@endsection
