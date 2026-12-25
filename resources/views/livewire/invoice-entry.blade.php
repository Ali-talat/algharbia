<div data-invoice-entry>
    @if($currentInvoice)
        <div role="presentation" style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1000;display:grid;place-items:center;padding:20px">
            <section role="dialog" aria-modal="true" aria-labelledby="invoice-viewer-title" style="background:#fff;border-radius:14px;width:min(900px,100%);max-height:90vh;overflow:auto;padding:20px;box-shadow:0 20px 60px rgba(0,0,0,.25)">
                <div class="top">
                    <h2 id="invoice-viewer-title">{{ $currentInvoice['title'] }}
                        @if($currentInvoice['status'] === 'cancelled') <span class="badge off">ملغاة</span> @endif
                    </h2>
                    <button type="button" class="btn light" wire:click="closeInvoice" aria-label="إغلاق">إغلاق ✕</button>
                </div>

                <div class="cards">
                    <div><b>{{ \App\Models\Invoice::TYPES[$type]['side'] === 'sales' ? 'العميل' : 'المورد' }}</b>{{ $currentInvoice['party'] }}</div>
                    <div><b>التاريخ</b>{{ $currentInvoice['date'] }}</div>
                    <div><b>المخزن</b>{{ $currentInvoice['warehouse'] }}</div>
                    <div><b>طريقة الدفع</b>{{ $currentInvoice['paymentType'] }}
                        @if($currentInvoice['treasury']) — {{ $currentInvoice['treasury'] }} ({{ $currentInvoice['paid'] }}) @endif
                    </div>
                    @if($currentInvoice['ref'])<div><b>الرقم المرجعي</b>{{ $currentInvoice['ref'] }}</div>@endif
                </div>

                @if($currentInvoice['isNote'])
                    <div class="card"><b>المبلغ:</b> {{ $currentInvoice['amount'] }} — <b>السبب:</b> {{ $currentInvoice['reason'] }}</div>
                @else
                    <div class="card">
                        <table>
                            <thead><tr><th>الصنف</th><th class="n">الكمية</th><th class="n">السعر</th><th class="n">الخصم</th><th class="n">الإجمالي</th></tr></thead>
                            <tbody>
                                @foreach($currentInvoice['lines'] as $line)
                                    <tr>
                                        <td>{{ $line['item'] }} ({{ $line['code'] }})</td>
                                        <td class="n">{{ $line['qty'] }}</td>
                                        <td class="n">{{ $line['price'] }}</td>
                                        <td class="n">{{ $line['discount'] }}</td>
                                        <td class="n">{{ $line['total'] }}</td>
                                    </tr>
                                @endforeach
                                <tr class="sum">
                                    <td colspan="3">خصم الفاتورة {{ $currentInvoice['discount'] }}</td>
                                    <td>الإجمالي</td>
                                    <td class="n">{{ $currentInvoice['total'] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="document-viewer-actions">
                    <div style="text-align:right">
                        <button type="button" class="btn light" wire:click="previousInvoice" @disabled(!$currentInvoice['hasPrevious']) wire:loading.attr="disabled">◀ السابق</button>
                    </div>
                    <div style="display:flex;justify-content:center;gap:8px">
                        @if($currentInvoice['status'] === 'posted')
                            <a class="btn" href="{{ $currentInvoice['editUrl'] }}">تعديل الفاتورة</a>
                        @endif
                        <a class="btn light" href="{{ route('invoices.pdf', $currentInvoice['id']) }}" target="_blank">تنزيل PDF</a>
                    </div>
                    <div style="text-align:left">
                        <button type="button" class="btn light" wire:click="nextInvoice" @disabled(!$currentInvoice['hasNext']) wire:loading.attr="disabled">التالي ▶</button>
                    </div>
                </div>
            </section>
        </div>
    @endif
</div>
