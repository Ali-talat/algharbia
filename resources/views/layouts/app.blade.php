<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'الغربية للدواجن')</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
@livewireStyles
</head>
<body>
<div class="layout">
<aside class="side" id="app-sidebar" aria-label="القائمة الرئيسية">
    <div class="side-brand"><div class="side-mark"><x-application-logo /></div><h1>الغربية للدواجن</h1></div>
    @can('dashboard.view')<a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">لوحة التحكم</a>@endcan
    @can('parties.view')<a href="{{ route('parties') }}" class="{{ request()->routeIs('parties') ? 'on' : '' }}">العملاء والموردون</a>@endcan
    @can('products.view')<a href="{{ route('items') }}" class="{{ request()->routeIs('items') ? 'on' : '' }}">الأصناف</a>@endcan
    @can('warehouses.view')<a href="{{ route('warehouses') }}" class="{{ request()->routeIs('warehouses') ? 'on' : '' }}">المخازن</a>@endcan
    <div class="sep"></div>
    @if(auth()->user()->can('purchases.view') || auth()->user()->can('purchases.create'))
    <details data-sidebar-dropdown="purchases" class="side-dropdown {{ request()->is('invoices*') && (request()->route('side') === 'purchases' || request()->route('type') === 'purchase' || request()->route('type') === 'pdebit' || request()->route('type') === 'preturn') ? 'is-open' : '' }}" {{ request()->is('invoices*') && (request()->route('side') === 'purchases' || request()->route('type') === 'purchase' || request()->route('type') === 'pdebit' || request()->route('type') === 'preturn') ? 'open' : '' }}>
        <summary>فواتير المشتريات</summary>
        <div class="side-submenu">
            @can('purchases.create')
                <a href="{{ route('invoices.create','purchase') }}">إضافة فاتورة مشتريات</a>
            @endcan
            @can('purchases.view')
                <a href="{{ route('invoices.index','purchases') }}?type=purchase">عرض فواتير المشتريات</a>
            @endcan
            @can('purchases.create')
                <a href="{{ route('invoices.create','pdebit') }}">إشعار خصم على المشتريات</a>
            @endcan
            @can('purchases.view')
                <a href="{{ route('invoices.index','purchases') }}?type=pdebit">عرض إشعار خصم المشتريات</a>
            @endcan
            @can('purchases.create')
                <a href="{{ route('invoices.create','preturn') }}">مردود مشتريات</a>
            @endcan
            @can('purchases.view')
                <a href="{{ route('invoices.index','purchases') }}?type=preturn">عرض مردود مشتريات</a>
                <a href="{{ route('invoices.index', ['side' => 'purchases', 'type' => 'purchase', 'unpriced' => 1]) }}">عرض فواتير المشتريات غير المسعرة</a>
            @endcan
        </div>
    </details>
    @endif
    @if(auth()->user()->can('sales.view') || auth()->user()->can('sales.create'))
    <details data-sidebar-dropdown="sales" class="side-dropdown {{ (request()->is('invoices*') && (request()->route('side') === 'sales' || request()->route('type') === 'sale' || request()->route('type') === 'scredit' || request()->route('type') === 'sreturn')) || (request()->routeIs('reports.show') && request()->route('key') === 'book_totals') ? 'is-open' : '' }}" {{ (request()->is('invoices*') && (request()->route('side') === 'sales' || request()->route('type') === 'sale' || request()->route('type') === 'scredit' || request()->route('type') === 'sreturn')) || (request()->routeIs('reports.show') && request()->route('key') === 'book_totals') ? 'open' : '' }}>
        <summary>فواتير المبيعات</summary>
        <div class="side-submenu">
            @can('sales.create')
                <a href="{{ route('invoices.create','sale') }}">إضافة فاتورة مبيعات</a>
            @endcan
            @can('sales.view')
                <a href="{{ route('invoices.index','sales') }}?type=sale">عرض فواتير المبيعات</a>
            @endcan
            @can('sales.create')
                <a href="{{ route('invoices.create','scredit') }}">إشعار خصم على المبيعات</a>
            @endcan
            @can('sales.view')
                <a href="{{ route('invoices.index','sales') }}?type=scredit">عرض إشعار خصم المبيعات</a>
            @endcan
            @can('sales.create')
                <a href="{{ route('invoices.create','sreturn') }}">مردود مبيعات</a>
            @endcan
            @can('sales.view')
                <a href="{{ route('invoices.index','sales') }}?type=sreturn">عرض مردود مبيعات</a>
            @endcan
            @can('reports.view')
                <a href="{{ route('reports.show', 'book_totals') }}" class="{{ request()->routeIs('reports.show') && request()->route('key') === 'book_totals' ? 'on' : '' }}">تجميع المبيعات حسب دفتر الأذون</a>
            @endcan
            @can('sales.view')
                <a href="{{ route('invoices.index', ['side' => 'sales', 'type' => 'sale', 'unpriced' => 1]) }}">عرض فواتير المبيعات غير المسعرة</a>
            @endcan
        </div>
    </details>
    @endif
    @if(auth()->user()->can('receipts.view') || auth()->user()->can('receipts.create'))
    <details data-sidebar-dropdown="receipts" class="side-dropdown {{ request()->routeIs('vouchers.index') && request()->route('type') === 'receipt' ? 'is-open' : '' }}" {{ request()->routeIs('vouchers.index') && request()->route('type') === 'receipt' ? 'open' : '' }}>
        <summary>سندات القبض</summary>
        <div class="side-submenu">
            @can('receipts.create')
                <a href="{{ route('vouchers.index','receipt') }}?mode=party#voucher-form">إضافة سند قبض لعميل أو مورد</a>
                <a href="{{ route('vouchers.index','receipt') }}?mode=expense#voucher-form">إضافة سند قبض مصروف</a>
            @endcan
            @can('receipts.view')
                <a href="{{ route('vouchers.index','receipt') }}?mode=party&view=1">عرض سندات القبض من العملاء والموردين</a>
                <a href="{{ route('vouchers.index','receipt') }}?mode=expense&view=1">عرض سندات قبض مصروف</a>
            @endcan
        </div>
    </details>
    @endif
    @if(auth()->user()->can('payments.view') || auth()->user()->can('payments.create'))
    <details data-sidebar-dropdown="payments" class="side-dropdown {{ request()->routeIs('vouchers.index') && request()->route('type') === 'payment' ? 'is-open' : '' }}" {{ request()->routeIs('vouchers.index') && request()->route('type') === 'payment' ? 'open' : '' }}>
        <summary>سندات الصرف</summary>
        <div class="side-submenu">
            @can('payments.create')
                <a href="{{ route('vouchers.index','payment') }}?mode=party#voucher-form">إضافة سند صرف لمورد أو عميل</a>
                <a href="{{ route('vouchers.index','payment') }}?mode=expense#voucher-form">إضافة سند صرف مصروف</a>
            @endcan
            @can('payments.view')
                <a href="{{ route('vouchers.index','payment') }}?mode=party&view=1">عرض سندات الصرف للموردين والعملاء</a>
                <a href="{{ route('vouchers.index','payment') }}?mode=expense&view=1">عرض سندات صرف المصروف</a>
            @endcan
        </div>
    </details>
    @endif
    @can('treasuries.view')
    <a href="{{ route('treasuries') }}">الخزائن والبنوك</a>
    @endcan
    @can('reports.view')
    <details data-sidebar-dropdown="reports" class="side-dropdown {{ request()->routeIs('reports') || (request()->routeIs('reports.show') && request()->route('key') !== 'book_totals') || request()->routeIs('reports.party-statement.pdf') || request()->routeIs('reports.sales-by-item') || request()->routeIs('reports.purchases-by-item') ? 'is-open' : '' }}" {{ request()->routeIs('reports') || (request()->routeIs('reports.show') && request()->route('key') !== 'book_totals') || request()->routeIs('reports.party-statement.pdf') || request()->routeIs('reports.sales-by-item') || request()->routeIs('reports.purchases-by-item') ? 'open' : '' }}>
        <summary>التقارير</summary>
        <div class="side-submenu report-submenu">
            @foreach(config('reports.groups', \App\Http\Controllers\ReportController::GROUPS) as $group => $reports)
                @php
                    $groupHasActiveReport = collect($reports)->has(request()->route('key'))
                        || ($group === 'الرقابة' && request()->routeIs('edits.*'));
                @endphp
                <details data-sidebar-dropdown="reports-group-{{ $loop->index }}" class="side-nested-dropdown {{ $groupHasActiveReport ? 'is-open' : '' }}" {{ $groupHasActiveReport ? 'open' : '' }}>
                    <summary>{{ $group }}</summary>
                    <div class="side-nested-submenu">
                        @foreach($reports as $key => $title)
                            <a href="{{ route('reports.show', $key) }}" class="{{ request()->route('key') === $key ? 'on' : '' }}">{{ $title }}</a>
                        @endforeach
                        @if($group === 'الرقابة')
                            <a href="{{ route('edits.index') }}" class="{{ request()->routeIs('edits.*') ? 'on' : '' }}">التعديلات</a>
                        @endif
                    </div>
                </details>
            @endforeach
        </div>
    </details>
    @endcan
    @can('users.view')<a href="{{ route('users') }}">المستخدمون</a>@endcan
    @can('permissions.view')<a href="{{ route('permissions.index') }}">الأدوار والصلاحيات</a>@endcan
    <div class="sep"></div>
    <form method="post" action="{{ route('logout') }}" style="padding:0 18px">@csrf<button class="btn light sm">خروج ({{ auth()->user()->name }})</button></form>
</aside>
<button type="button" class="sidebar-backdrop" data-sidebar-backdrop aria-label="إغلاق القائمة" hidden></button>
<main class="main">
    <header class="top-navbar">
        <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-label="فتح القائمة" aria-controls="app-sidebar" aria-expanded="false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
        <div class="top-navbar-title">
            <span class="top-navbar-dot"></span>
            <strong>@yield('title', 'لوحة التحكم')</strong>
        </div>
        @can('parties.view')
        <form method="get" action="{{ route('search.party') }}" class="party-account-search" id="party-account-search">
            <div class="party-search-wrap">
                <input type="search" id="party-search-input" name="q" value="{{ request('party_q') }}" placeholder="كشف حساب عميل" autocomplete="off" required>
                <input type="hidden" id="party-search-id" name="party_id">
                <div class="party-search-results" id="party-search-results" role="listbox" hidden></div>
            </div>
            <button type="submit">كشف الحساب</button>
        </form>
        @endcan
        @if(auth()->user()->can('sales.view') || auth()->user()->can('purchases.view') || auth()->user()->can('receipts.view') || auth()->user()->can('payments.view'))
        <form method="get" action="{{ route('search.document') }}" class="top-search">
            <select name="type" aria-label="نوع البحث" required>
                <option value="" disabled {{ request('type') ? '' : 'selected' }}>اختر النوع</option>
                <option value="purchase" @selected(request('type')==='purchase')>فاتورة مشتريات</option>
                <option value="sale" @selected(request('type')==='sale')>فاتورة مبيعات</option>
                <option value="receipt" @selected(request('type')==='receipt')>سند قبض</option>
                <option value="payment" @selected(request('type')==='payment')>سند صرف</option>
            </select>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="ابحث برقم الفاتورة أو السند" required>
            <button type="submit" aria-label="بحث">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.5 4a6.5 6.5 0 1 1 0 13 6.5 6.5 0 0 1 0-13Zm0 2a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9Zm5.3 8.8 1.4-1.4 4.5 4.5-1.4 1.4-4.5-4.5Z"/></svg>
            </button>
        </form>
        @endif
        <details class="top-user-menu" data-user-menu>
            <summary aria-label="قائمة حساب المستخدم">
                <span class="top-user-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                <span class="top-user-name">{{ auth()->user()->name }}</span>
                <svg class="top-user-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"></path></svg>
            </summary>
            <div class="top-user-dropdown">
                <div class="top-user-dropdown-heading">
                    <span class="top-user-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
                </div>
                <a class="top-user-dropdown-link" href="{{ route('account') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"></circle><path d="M5 20a7 7 0 0 1 14 0"></path></svg>
                    <span>حسابي</span>
                </a>
                <form method="post" action="{{ route('logout') }}" class="top-user-logout">
                    @csrf
                    <button type="submit">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3"></path><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"></path></svg>
                        <span>تسجيل الخروج</span>
                    </button>
                </form>
            </div>
        </details>
    </header>
    <div id="app-notification" class="app-notification"
        data-notification-type="{{ session('ok') ? 'success' : '' }}"
        role="status" aria-live="polite" @if(!session('ok')) hidden @endif>
        <span class="app-notification-icon" aria-hidden="true"></span>
        <span class="app-notification-message" data-notification-message>{{ session('ok') }}</span>
        <button type="button" class="app-notification-close" data-notification-close aria-label="إغلاق الإشعار">×</button>
    </div>
    @if($errors->any())<div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    @livewire('document-viewer')
    @yield('content')
</main>
</div>
@stack("scripts")
@livewireScripts
<script>
(() => {
    const notification = document.getElementById('app-notification');
    if (!notification) return;

    const messageElement = notification.querySelector('[data-notification-message]');
    const closeButton = notification.querySelector('[data-notification-close]');
    if (!messageElement || !closeButton) return;

    let hideTimeout;
    const hideNotification = () => {
        window.clearTimeout(hideTimeout);
        notification.hidden = true;
    };
    const showNotification = (message, type) => {
        if (typeof message !== 'string' || !message.trim() || !['success', 'error'].includes(type)) return;

        messageElement.textContent = message;
        notification.dataset.notificationType = type;
        notification.setAttribute('role', type === 'error' ? 'alert' : 'status');
        notification.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
        notification.hidden = false;
        window.clearTimeout(hideTimeout);
        hideTimeout = window.setTimeout(hideNotification, 5000);
    };

    closeButton.addEventListener('click', hideNotification);
    window.showAppNotification = showNotification;
    window.addEventListener('toast', event => {
        const detail = event.detail || {};
        showNotification(detail.message, detail.type);
    });

    const initialMessage = messageElement.textContent.trim();
    if (initialMessage) showNotification(initialMessage, notification.dataset.notificationType);
})();

(() => {
    const formatIsoDate = iso => {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        if (!match) return '';

        const [, year, month, day] = match;
        return isValidDate(Number(day), Number(month), Number(year)) ? `${day}/${month}/${year}` : '';
    };

    const parseDisplayDate = value => {
        const date = (value || '').trim();
        if (!date) return '';

        const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(date);
        if (!match) return null;

        const [, day, month, year] = match;
        if (!isValidDate(Number(day), Number(month), Number(year))) return null;

        return `${year}-${month}-${day}`;
    };

    const isValidDate = (day, month, year) => {
        if (year < 1 || month < 1 || month > 12 || day < 1) return false;
        const leapYear = year % 4 === 0 && (year % 100 !== 0 || year % 400 === 0);
        const daysInMonth = [31, leapYear ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        return day <= daysInMonth[month - 1];
    };

    const emitModelUpdate = (field, value) => {
        const model = field.querySelector('[data-date-iso]');
        const picker = field.querySelector('[data-date-picker]');
        model.value = value;
        picker.value = value;
        field.dataset.dateWriting = 'true';
        model.dispatchEvent(new Event('input', { bubbles: true }));
        model.dispatchEvent(new Event('change', { bubbles: true }));
        delete field.dataset.dateWriting;
    };

    const syncFromModel = field => {
        const model = field.querySelector('[data-date-iso]');
        const display = field.querySelector('[data-date-display]');
        const picker = field.querySelector('[data-date-picker]');
        display.value = formatIsoDate(model.value);
        picker.value = model.value;
        display.setCustomValidity('');
    };

    const initializeField = field => {
        const model = field.querySelector('[data-date-iso]');
        const display = field.querySelector('[data-date-display]');
        const picker = field.querySelector('[data-date-picker]');
        if (!model || !display || !picker) return;

        if (field.dataset.dateInitialized) {
            syncFromModel(field);
            return;
        }

        field.dataset.dateInitialized = 'true';
        display.addEventListener('input', () => {
            const value = parseDisplayDate(display.value);
            display.setCustomValidity(value === null ? 'أدخل التاريخ بصيغة يوم/شهر/سنة صحيحة.' : '');
            emitModelUpdate(field, value || '');
        });
        picker.addEventListener('change', () => {
            display.value = formatIsoDate(picker.value);
            display.setCustomValidity('');
            emitModelUpdate(field, picker.value);
        });
        model.addEventListener('input', () => {
            if (!field.dataset.dateWriting) syncFromModel(field);
        });
        model.addEventListener('change', () => {
            if (!field.dataset.dateWriting) syncFromModel(field);
        });
        syncFromModel(field);
    };

    const syncDateFields = root => {
        const fields = [];
        if (root instanceof Element && root.matches('[data-date-field]')) fields.push(root);
        if (root.querySelectorAll) fields.push(...root.querySelectorAll('[data-date-field]'));
        fields.forEach(initializeField);
    };

    window.syncDateFields = syncDateFields;
    syncDateFields(document);

    let livewireHookInstalled = false;
    const installLivewireHook = () => {
        if (!window.Livewire || livewireHookInstalled) return;
        livewireHookInstalled = true;
        window.Livewire.hook('morphed', ({ el }) => syncDateFields(el));
    };

    document.addEventListener('livewire:init', installLivewireHook);
    installLivewireHook();
})();

(() => {
    const userMenu = document.querySelector('[data-user-menu]');
    if (!userMenu) return;

    document.addEventListener('click', event => {
        if (!userMenu.contains(event.target)) userMenu.open = false;
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && userMenu.open) {
            userMenu.open = false;
            userMenu.querySelector('summary').focus();
        }
    });
})();

(() => {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    if (!toggle || !sidebar || !backdrop) return;

    const setOpen = (open, restoreFocus = false) => {
        sidebar.classList.toggle('is-open', open);
        backdrop.hidden = !open;
        document.body.classList.toggle('sidebar-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'إغلاق القائمة' : 'فتح القائمة');

        if (open) {
            const firstItem = sidebar.querySelector('a, summary, button');
            if (firstItem) firstItem.focus();
        } else if (restoreFocus) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('is-open')));
    backdrop.addEventListener('click', () => setOpen(false, true));
    sidebar.addEventListener('click', event => {
        if (event.target.closest('a')) setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            setOpen(false, true);
        }
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth > 700 && sidebar.classList.contains('is-open')) setOpen(false);
    });
})();

(() => {
    const storageKey = 'sidebar-dropdown-state';

    const getState = () => {
        try {
            return JSON.parse(localStorage.getItem(storageKey) || '{}');
        } catch (_) {
            return {};
        }
    };

    const restoreState = () => {
        const state = getState();
        document.querySelectorAll('[data-sidebar-dropdown]').forEach(dropdown => {
            const key = dropdown.dataset.sidebarDropdown;
            if (Object.prototype.hasOwnProperty.call(state, key)) {
                dropdown.open = Boolean(state[key]);
            }
        });
    };

    const bindToggleEvents = () => {
        document.querySelectorAll('[data-sidebar-dropdown]').forEach(dropdown => {
            if (dropdown.dataset.sidebarBound === 'true') return;
            dropdown.dataset.sidebarBound = 'true';
            dropdown.addEventListener('toggle', () => {
                const state = getState();
                state[dropdown.dataset.sidebarDropdown] = dropdown.open;
                localStorage.setItem(storageKey, JSON.stringify(state));
            });
        });
    };

    restoreState();
    bindToggleEvents();

    document.addEventListener('livewire:navigated', () => {
        Livewire.dispatch('close-document');
        bindToggleEvents();
        restoreState();
    });
})();

(() => {
    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0) return;

        const documentElement = event.target.closest('[data-open-document]');
        if (documentElement) {
            if (event.target.closest('button, form, select') && !event.target.closest('[data-open-document]')) return;
            event.preventDefault();
            Livewire.dispatch('open-document', {
                kind: documentElement.dataset.openDocument,
                id: Number(documentElement.dataset.documentId),
            });
            return;
        }

        const link = event.target.closest('a[href]');
        if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            const url = new URL(link.href, window.location.href);
            const isDownload = link.hasAttribute('download') || link.target === '_blank' || /\/pdf(?:$|[?])/i.test(url.pathname + url.search);
            if (url.origin === window.location.origin && !isDownload && link.href !== window.location.href) {
                event.preventDefault();
                Livewire.navigate(url.href);
                return;
            }
        }

        const row = event.target.closest('[data-open-document]');
        if (!row) return;
        if (event.target.closest('button, form, select, a')) return;
        Livewire.dispatch('open-document', {
            kind: row.dataset.openDocument,
            id: Number(row.dataset.documentId),
        });
    });

    const documentSearch = document.querySelector('.top-search');
    if (documentSearch) {
        documentSearch.addEventListener('submit', async event => {
            event.preventDefault();
            const formData = new FormData(documentSearch);
            const url = new URL(documentSearch.action);
            formData.forEach((value, key) => url.searchParams.set(key, value));

            try {
                const response = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await response.json();
                if (data.kind) {
                    Livewire.dispatch('open-document', { kind: data.kind, id: Number(data.id) });
                } else if (data.redirect) {
                    window.location.assign(data.redirect);
                } else {
                    alert('تعذر العثور على المستند.');
                }
            } catch (_) {
                alert('تعذر البحث عن المستند.');
            }
        });
    }
})();

(() => {
    const form = document.getElementById('party-account-search');
    if (!form) return;

    const input = document.getElementById('party-search-input');
    const hiddenId = document.getElementById('party-search-id');
    const results = document.getElementById('party-search-results');
    const url = @json(route('search.party.suggestions'));
    let timer;
    let activeIndex = -1;
    let matches = [];

    const closeResults = () => {
        results.hidden = true;
        activeIndex = -1;
    };

    const selectParty = (party) => {
        input.value = party.name;
        hiddenId.value = party.id;
        closeResults();
        form.submit();
    };

    const render = () => {
        results.innerHTML = '';
        activeIndex = -1;

        if (!matches.length) {
            results.innerHTML = '<div class="party-search-empty">لا توجد نتائج مطابقة</div>';
            results.hidden = false;
            return;
        }

        matches.forEach((party, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'party-search-option';
            button.setAttribute('role', 'option');
            button.innerHTML = '<span class="party-name"></span><span class="party-code"></span>';
            button.querySelector('.party-name').textContent = party.name;
            button.querySelector('.party-code').textContent = party.code;
            button.addEventListener('mousedown', event => event.preventDefault());
            button.addEventListener('click', () => selectParty(party));
            results.appendChild(button);
        });

        results.hidden = false;
    };

    input.addEventListener('input', () => {
        hiddenId.value = '';
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 1) {
            matches = [];
            closeResults();
            return;
        }

        timer = setTimeout(async () => {
            try {
                const response = await fetch(url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                matches = await response.json();
                render();
            } catch (_) {
                matches = [];
                closeResults();
            }
        }, 180);
    });

    input.addEventListener('keydown', event => {
        const options = results.querySelectorAll('.party-search-option');
        if (event.key === 'ArrowDown' && options.length) {
            event.preventDefault();
            activeIndex = (activeIndex + 1) % options.length;
        } else if (event.key === 'ArrowUp' && options.length) {
            event.preventDefault();
            activeIndex = (activeIndex - 1 + options.length) % options.length;
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            selectParty(matches[activeIndex]);
            return;
        } else {
            return;
        }

        options.forEach((option, index) => option.classList.toggle('is-active', index === activeIndex));
        options[activeIndex]?.scrollIntoView({ block: 'nearest' });
    });

    input.addEventListener('blur', () => setTimeout(closeResults, 160));
})();
</script>
</body>
</html>
