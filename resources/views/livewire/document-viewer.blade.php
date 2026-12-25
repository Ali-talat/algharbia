<div
    x-on:keydown.window.escape="$wire.document && $wire.closeDocument()"
    x-on:keydown.window.arrow-up.prevent="$wire.document && $wire.previousDocument()"
    x-on:keydown.window.arrow-down.prevent="$wire.document && $wire.nextDocument()">
    @if($document)
        <div role="presentation" wire:click="closeDocument" style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1000;display:grid;place-items:center;padding:20px">
            <section class="document-viewer-panel @if($document['kind'] === 'invoice') invoice-viewer--{{ $document['side'] }} @endif" role="dialog" aria-modal="true" aria-labelledby="document-viewer-title" wire:click.stop style="background:#fff;border-radius:14px;width:min(900px,100%);max-height:90vh;overflow:auto;padding:20px;box-shadow:0 20px 60px rgba(0,0,0,.25)">
                <div class="top">
                    <h2 id="document-viewer-title">{{ $document['title'] }}
                        @if($document['status'] === 'cancelled') <span class="badge off">ملغى</span> @endif
                    </h2>
                    <button type="button" class="btn light" wire:click="closeDocument" aria-label="إغلاق">إغلاق ✕</button>
                </div>

                @if($document['kind'] === 'invoice')
                    <div class="cards">
                        <div><b>{{ $document['partyLabel'] }}</b>{{ $document['party'] }}</div>
                        <div><b>التاريخ</b>{{ $document['date'] }}</div>
                        <div><b>المخزن</b>{{ $document['warehouse'] }}</div>
                        <div><b>طريقة الدفع</b>{{ $document['paymentType'] }}@if($document['treasury']) — {{ $document['treasury'] }} ({{ $document['paid'] }}) @endif</div>
                        <div><strong>أضافها</strong> {{ $document['creator'] }}<small class="voucher-audit-date">تاريخ الإضافة: {{ $document['createdAt'] }}</small></div>
                        @if($document['editor'])
                            <div><strong>عدلها</strong> {{ $document['editor'] }}<small class="voucher-audit-date">تاريخ آخر تعديل: {{ $document['editedAt'] }}</small></div>
                        @endif
                        @if($document['ref'] || $document['linkedSaleNo'] || $document['linkedPurchaseNo'])
                            <div>
                                <b>الرقم المرجعي</b>
                                @if($document['linkedPurchaseNo'])
                                    <a class="linked-invoice-reference" href="{{ $document['linkedPurchaseUrl'] }}" data-open-document="invoice" data-document-id="{{ $document['linkedPurchaseId'] }}">{{ $document['ref'] ?: 'مرتبطة بفاتورة شراء رقم '.$document['linkedPurchaseNo'] }}</a>
                                @else
                                    {{ $document['ref'] ?: '—' }}
                                @endif
                                @if($document['linkedSaleNo'])
                                    <a class="linked-invoice-reference" href="{{ $document['linkedSaleUrl'] }}" data-open-document="invoice" data-document-id="{{ $document['linkedSaleId'] }}">مرتبط بها فاتورة بيع رقم {{ $document['linkedSaleNo'] }}</a>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if($document['description'])
                        <div class="card"><h3>البيان / التفاصيل</h3><p style="white-space:pre-wrap;margin:0">{{ $document['description'] }}</p></div>
                    @endif

                    @if($document['isNote'])
                        <div class="card"><b>المبلغ:</b> {{ $document['amount'] }} — <b>السبب:</b> {{ $document['reason'] }}</div>
                    @else
                        <div class="card">
                            <table>
                                <thead><tr><th>الصنف</th><th class="n">الكمية</th><th class="n">السعر</th><th class="n">الخصم</th><th class="n">الإجمالي</th></tr></thead>
                                <tbody>
                                    @foreach($document['lines'] as $line)
                                        <tr><td>{{ $line['item'] }} ({{ $line['code'] }})</td><td class="n">{{ $line['qty'] }}</td><td class="n">{{ $line['price'] }}</td><td class="n">{{ $line['discount'] }}</td><td class="n">{{ $line['total'] }}</td></tr>
                                    @endforeach
                                    <tr class="sum"><td colspan="3">خصم الفاتورة {{ $document['discount'] }}</td><td>الإجمالي</td><td class="n">{{ $document['total'] }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                @else
                    <div class="cards">
                        <div><b>التاريخ</b>{{ $document['date'] }}</div>
                        <div><b>{{ $document['partyLabel'] }}</b>{{ $document['party'] }}</div>
                        <div><b>الخزينة</b>{{ $document['treasury'] }}</div>
                        <div><b>المبلغ</b>{{ $document['amount'] }}</div>
                        <div><b>طريقة الدفع</b>{{ $document['payMethod'] }}</div>
                        @if($document['payMethod'] === 'شيك')
                            <div><b>رقم الشيك</b>{{ $document['chequeNo'] ?? '—' }}</div>
                            <div><b>البنك</b>{{ $document['chequeBank'] ?? '—' }}</div>
                            <div><b>استحقاق</b>{{ $document['chequeDue'] ?? '—' }}</div>
                            <div><b>حالة الشيك</b>{{ $document['chequeStatus'] ?? '—' }}</div>
                        @endif
                        @if($document['description'])<div><b>البيان</b>{{ $document['description'] }}</div>@endif
                    </div>
                @endif

                <div class="document-viewer-actions">
                    <div style="text-align:right">
                        <button type="button" class="btn light" wire:click="previousDocument" @disabled(!$document['hasPrevious']) wire:loading.attr="disabled">◀ السابق</button>
                    </div>
                    <div style="display:flex;justify-content:center;gap:8px">
                        @if($document['kind'] === 'invoice')
                            @if($document['status'] === 'posted')
                                <a class="btn" href="{{ $document['editUrl'] }}" wire:click="closeDocument">تعديل الفاتورة</a>
                            @endif
                            <a class="btn light" href="{{ route('invoices.pdf', $document['id']) }}" target="_blank" wire:click="closeDocument">تنزيل PDF</a>
                        @endif
                    </div>
                    <div style="text-align:left">
                        <button type="button" class="btn light" wire:click="nextDocument" @disabled(!$document['hasNext']) wire:loading.attr="disabled">التالي ▶</button>
                    </div>
                </div>
            </section>
        </div>
    @endif
</div>
