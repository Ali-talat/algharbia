@extends('layouts.app')
@section('content')
<div class="dashboard-header">
 <div>
  <p class="dashboard-eyebrow">نظرة عامة</p>
  <h2>لوحة التحكم</h2>
 </div>
 <div class="dashboard-date">
  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2"></rect><path d="M7.5 3v4M16.5 3v4M3.5 9.5h17M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01"></path></svg>
  <span>{{ now()->format('d/m/Y') }}</span>
 </div>
</div>

<div class="dashboard-stats">
 <a class="stat-card stat-sales dashboard-sales-link" href="{{ route('reports.sales-by-item') }}" aria-label="اختيار صنف وفترة لعرض المبيعات">
  <div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5M4 19h17"></path><path d="m7 15 4-4 3 2 6-7"></path><path d="M15.5 6H20v4.5"></path></svg></div>
  <div><p>مبيعات الشهر لصنف محدد</p><strong>اختر الصنف والفترة</strong></div>
 </a>
 <a class="stat-card stat-purchases dashboard-purchases-link" href="{{ route('reports.purchases-by-item') }}" aria-label="اختيار صنف أو كل الأصناف وفترة لعرض المشتريات">
  <div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h2l2.2 10.1a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 1.9-1.4L21 9H7"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle><path d="M12 7h6m-3-3v6"></path></svg></div>
  <div><p>مشتريات الشهر</p><strong>اختر الصنف أو الكل</strong></div>
 </a>
 <article class="stat-card stat-parties">
  <div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"></circle><path d="M2.5 20v-1.5A5.5 5.5 0 0 1 8 13h2a5.5 5.5 0 0 1 5.5 5.5V20z"></path><path d="M16 4.8a3.5 3.5 0 0 1 0 6.7M17 13.2a5.4 5.4 0 0 1 4.5 5.3V20"></path></svg></div>
  <div><p>العملاء والموردون</p><strong>{{ $partyCount }}</strong></div>
 </article>
 <article class="stat-card stat-stock">
  <div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M10.3 4.5 2.7 18a1.8 1.8 0 0 0 1.6 2.7h15.4a1.8 1.8 0 0 0 1.6-2.7L13.7 4.5a2 2 0 0 0-3.4 0Z"></path><path d="M12 9v5m0 3h.01"></path></svg></div>
  <div><p>أصناف تحت الحد الأدنى</p><strong>{{ $low->count() }}</strong></div>
 </article>
</div>

<div class="dashboard-grid">
 <section class="dashboard-panel">
  <div class="panel-heading">
   <span class="panel-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 9h18L12 4 3 9Z"></path><path d="M5 10v8m4-8v8m6-8v8m4-8v8M3 20h18"></path></svg></span>
   <div><p>الوضع المالي</p><h3>أرصدة الخزائن</h3></div>
  </div>
  <div class="table-wrap">
   <table>
    <thead><tr><th>الخزينة</th><th class="n">الرصيد</th><th></th></tr></thead>
    <tbody>
    @foreach($treasuries as $t)
     <tr>
      <td><span class="treasury-dot"></span>{{ $t->name }}</td>
      <td class="n treasury-balance">{{ number_format($t->bal,2) }} ج.م</td>
      <td><a class="statement-link" href="{{ route('reports.show','treasury_statement') }}?run=1&treasury_id={{ $t->id }}&from={{ now()->startOfYear()->toDateString() }}&to={{ now()->toDateString() }}">كشف الحركة</a></td>
     </tr>
    @endforeach
    </tbody>
   </table>
  </div>
 </section>

 <section class="dashboard-panel">
  <div class="panel-heading">
   <span class="panel-heading-icon cheque-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h4"></path><circle cx="17" cy="15" r="1.5"></circle></svg></span>
   <div><p>المتابعة</p><h3>شيكات تحت الصرف</h3></div>
  </div>
  <div class="table-wrap">
   <table>
    <thead><tr><th>رقم الشيك</th><th>الجهة</th><th>الاستحقاق</th><th class="n">المبلغ</th></tr></thead>
    <tbody>
    @forelse($cheques as $c)
     <tr>
      <td><span class="cheque-number">{{ $c->cheque_no }}</span></td>
      <td>{{ $c->party->name ?? $c->category }}</td>
      <td>{{ $c->cheque_due?->format('d/m/Y') }}</td>
      <td class="n">{{ number_format($c->amount,2) }} ج.م</td>
     </tr>
    @empty
     <tr><td colspan="4" class="muted dashboard-empty">لا توجد شيكات معلقة</td></tr>
    @endforelse
    </tbody>
   </table>
  </div>
 </section>
</div>
@endsection
