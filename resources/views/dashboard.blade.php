@extends('layouts.app')
@section('content')
@php($businessDate = \App\Services\BusinessDate::get())
<div class="dashboard-header">
 <div>
  <p class="dashboard-eyebrow">نظرة عامة</p>
  <h2>لوحة التحكم</h2>
 </div>
 <div class="dashboard-dates">
  <div class="dashboard-date">
   <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2"></rect><path d="M7.5 3v4M16.5 3v4M3.5 9.5h17M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01"></path></svg>
   <span title="تاريخ اليوم">{{ now()->format('d/m/Y') }}</span>
  </div>
  @can('database.backup')
  <a class="dashboard-backup-button" href="{{ route('dashboard.database-backup') }}" title="تنزيل نسخة احتياطية من قاعدة البيانات">
   <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5"></path><path d="M5 20h14"></path></svg>
   <span>نسخة احتياطية</span>
  </a>
  @endcan
  <form class="dashboard-business-date" method="post" action="{{ route('dashboard.business-date') }}">
   @csrf
   <label for="dashboard-business-date">تاريخ الفواتير والسندات</label>
   <x-date-input id="dashboard-business-date" name="business_date" :value="$businessDate" required />
   <button type="submit" aria-label="حفظ تاريخ الفواتير والسندات" title="حفظ تاريخ المستندات"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12l2 2v16H5z"/><path d="M8 3v6h8V3M8 21v-7h8v7"/></svg></button>
  </form>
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
 <a class="stat-card stat-purchases-by-supplier dashboard-analysis-card" href="{{ route('reports.purchases-by-supplier') }}" aria-label="تحليل المشتريات حسب المورد">
  <div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 7h18v11H3z"/><path d="M3 7l3-4h12l3 4M8 11h8M12 8v6"/><circle cx="18" cy="17" r="2.5"/><path d="M16.8 17h2.4M18 15.8v2.4"/></svg></div>
  <div><p>تحليل المشتريات حسب المورد</p><strong>تقرير مشتريات صنف من مورد</strong></div>
 </a>
 <a class="stat-card stat-sales-by-customer dashboard-analysis-card" href="{{ route('reports.sales-by-customer') }}" aria-label="تحليل المبيعات حسب العميل">
  <div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3.5 20v-2a5.5 5.5 0 0 1 11 0v2M15 5l2 2 4-4"/><path d="M15 10h6v10H15z"/></svg></div>
  <div><p>تحليل المبيعات حسب العميل</p><strong>تقرير مبيعات صنف لعميل</strong></div>
 </a>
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
      <td><a class="statement-link" href="{{ route('reports.show','treasury_statement') }}?run=1&treasury_id={{ $t->id }}&from={{ $businessDate }}&to={{ $businessDate }}">كشف الحركة</a></td>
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
