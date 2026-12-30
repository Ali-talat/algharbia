<div
    x-on:keydown.window.escape="$wire.linkedDocument ? $wire.closeLinkedDocument() : ($wire.document && $wire.closeDocument())"
    x-on:keydown.window.arrow-up.prevent="!$wire.linkedDocument && $wire.document && $wire.nextDocument()"
    x-on:keydown.window.arrow-down.prevent="!$wire.linkedDocument && $wire.document && $wire.previousDocument()">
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
                    <div class="cards invoice-primary-details">
                        <div><b>{{ $document['partyLabel'] }}</b>{{ $document['party'] }}</div>
                        <div><b>التاريخ</b>{{ $document['date'] }}</div>
                        <div><b>المخزن</b>{{ $document['warehouse'] }}</div>
                        <div><b>طريقة الدفع</b>{{ $document['paymentType'] }}@if($document['treasury']) — {{ $document['treasury'] }} ({{ $document['paid'] }}) @endif</div>
                    </div>

                    @php
                        $secondaryCardCount = 1;
                        $secondaryCardCount += $document['editor'] ? 1 : 0;
                        $secondaryCardCount += ($document['linkedSaleNo'] || $document['linkedPurchaseNo']) ? 1 : 0;
                        $secondaryCardCount += trim((string) ($document['ref'] ?? '')) !== '' ? 1 : 0;
                    @endphp
                    <div class="cards invoice-secondary-details" style="--invoice-secondary-count: {{ $secondaryCardCount }}">
                        <div><strong>أضافها</strong> {{ $document['creator'] }}<small class="voucher-audit-date">تاريخ الإضافة: {{ $document['createdAt'] }}</small></div>
                        @if($document['editor'])
                            <div><strong>عدلها</strong> {{ $document['editor'] }}<small class="voucher-audit-date">تاريخ آخر تعديل: {{ $document['editedAt'] }}</small></div>
                        @endif
                        @if($document['linkedSaleNo'] || $document['linkedPurchaseNo'])
                            <div>
                                <b>الفاتورة المرتبطة</b>
                                @if($document['linkedPurchaseNo'])
                                    <button type="button" class="linked-invoice-reference" wire:click.stop="openLinkedInvoice({{ $document['linkedPurchaseId'] }})">مرتبطة بفاتورة شراء رقم {{ $document['linkedPurchaseNo'] }}</button>
                                @endif
                                @if($document['linkedSaleNo'])
                                    <button type="button" class="linked-invoice-reference" wire:click.stop="openLinkedInvoice({{ $document['linkedSaleId'] }})">مرتبط بها فاتورة بيع رقم {{ $document['linkedSaleNo'] }}</button>
                                @endif
                            </div>
                        @endif
                        @if(trim((string) ($document['ref'] ?? '')) !== '')
                            <div><b>الرقم المرجعي</b>{{ $document['ref'] }}</div>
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
                        <div><b>أضافها</b>{{ $document['creator'] }}<small class="voucher-audit-date">تاريخ الإضافة: {{ $document['createdAt'] }}</small></div>
                        @if($document['editor'])
                            <div><b>عدلها</b>{{ $document['editor'] }}<small class="voucher-audit-date">تاريخ آخر تعديل: {{ $document['editedAt'] }}</small></div>
                        @endif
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
                        @elseif($document['status'] === 'posted' && $document['canEdit'])
                            <a class="btn" href="{{ route('vouchers.index', ['type' => $document['type'], 'mode' => $document['mode'], 'edit' => $document['id']]) }}#voucher-form" wire:click="closeDocument">تعديل السند</a>
                        @endif
                    </div>
                    <div style="text-align:left">
                        <button type="button" class="btn light" wire:click="nextDocument" @disabled(!$document['hasNext']) wire:loading.attr="disabled">التالي ▶</button>
                    </div>
                </div>
            </section>
        </div>

        @if($linkedDocument)
            <div role="presentation" wire:click="closeLinkedDocument" style="position:fixed;inset:0;background:rgba(15,23,42,.62);z-index:1100;display:grid;place-items:center;padding:20px">
                <section class="document-viewer-panel linked-document-viewer invoice-viewer--{{ $linkedDocument['side'] }}" role="dialog" aria-modal="true" aria-labelledby="linked-document-viewer-title" wire:click.stop style="background:#fff;border-radius:14px;width:min(900px,100%);max-height:90vh;overflow:auto;padding:20px;box-shadow:0 20px 60px rgba(0,0,0,.35)">
                    <div class="top">
                        <h2 id="linked-document-viewer-title">{{ $linkedDocument['title'] }}
                            @if($linkedDocument['status'] === 'cancelled') <span class="badge off">ملغى</span> @endif
                        </h2>
                        <button type="button" class="btn light" wire:click="closeLinkedDocument" aria-label="إغلاق الفاتورة المرتبطة">إغلاق ✕</button>
                    </div>

                    <div class="cards invoice-primary-details">
                        <div><b>{{ $linkedDocument['partyLabel'] }}</b>{{ $linkedDocument['party'] }}</div>
                        <div><b>التاريخ</b>{{ $linkedDocument['date'] }}</div>
                        <div><b>المخزن</b>{{ $linkedDocument['warehouse'] }}</div>
                        <div><b>طريقة الدفع</b>{{ $linkedDocument['paymentType'] }}@if($linkedDocument['treasury']) — {{ $linkedDocument['treasury'] }} ({{ $linkedDocument['paid'] }}) @endif</div>
                    </div>

                    @php
                        $linkedSecondaryCardCount = 1;
                        $linkedSecondaryCardCount += $linkedDocument['editor'] ? 1 : 0;
                        $linkedSecondaryCardCount += trim((string) ($linkedDocument['ref'] ?? '')) !== '' ? 1 : 0;
                    @endphp
                    <div class="cards invoice-secondary-details" style="--invoice-secondary-count: {{ $linkedSecondaryCardCount }}">
                        <div><strong>أضافها</strong> {{ $linkedDocument['creator'] }}<small class="voucher-audit-date">تاريخ الإضافة: {{ $linkedDocument['createdAt'] }}</small></div>
                        @if($linkedDocument['editor'])
                            <div><strong>عدلها</strong> {{ $linkedDocument['editor'] }}<small class="voucher-audit-date">تاريخ آخر تعديل: {{ $linkedDocument['editedAt'] }}</small></div>
                        @endif
                        @if(trim((string) ($linkedDocument['ref'] ?? '')) !== '')
                            <div><b>الرقم المرجعي</b>{{ $linkedDocument['ref'] }}</div>
                        @endif
                    </div>

                    @if($linkedDocument['description'])
                        <div class="card"><h3>البيان / التفاصيل</h3><p style="white-space:pre-wrap;margin:0">{{ $linkedDocument['description'] }}</p></div>
                    @endif

                    @if($linkedDocument['isNote'])
                        <div class="card"><b>المبلغ:</b> {{ $linkedDocument['amount'] }} — <b>السبب:</b> {{ $linkedDocument['reason'] }}</div>
                    @else
                        <div class="card">
                            <table>
                                <thead><tr><th>الصنف</th><th class="n">الكمية</th><th class="n">السعر</th><th class="n">الخصم</th><th class="n">الإجمالي</th></tr></thead>
                                <tbody>
                                    @foreach($linkedDocument['lines'] as $line)
                                        <tr><td>{{ $line['item'] }} ({{ $line['code'] }})</td><td class="n">{{ $line['qty'] }}</td><td class="n">{{ $line['price'] }}</td><td class="n">{{ $line['discount'] }}</td><td class="n">{{ $line['total'] }}</td></tr>
                                    @endforeach
                                    <tr class="sum"><td colspan="3">خصم الفاتورة {{ $linkedDocument['discount'] }}</td><td>الإجمالي</td><td class="n">{{ $linkedDocument['total'] }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        @endif
    @endif
</div>
