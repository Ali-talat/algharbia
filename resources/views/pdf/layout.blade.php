<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: dejavusans; font-size: 11pt; color: #172b26; text-align: right; }
        h1 { color: #195448; font-size: 18pt; margin: 0 0 4px; }
        h2 { color: #195448; font-size: 14pt; margin: 12px 0 8px; }
        h3 { color: #195448; font-size: 12pt; margin: 12px 0 6px; }
        p { margin: 4px 0; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5d0; padding: 5px; }
        th { background-color: #edf7f3; font-weight: bold; }
        .plain td, .plain th { border: 0; }
        .number { text-align: center; }
        .muted { color: #60736c; font-size: 9pt; }
        .total { background-color: #edf7f3; font-weight: bold; }
        .heading { border-bottom: 1px solid #195448; padding-bottom: 8px; margin-bottom: 12px; }
        .pdf-heading-table { width: 100%; border: 0; }
        .pdf-heading-table td { border: 0; padding: 0; vertical-align: middle; }
        .pdf-heading-logo { width: 44px; text-align: center; }
        .pdf-heading-logo svg { width: 36px; height: 36px; display: block; margin: 2px auto; }
        .pdf-heading-text { text-align: right; }
    </style>
</head>
<body>
    @hasSection('header')
        @yield('header')
    @else
        <div class="heading">
            <table class="pdf-heading-table" dir="rtl">
                <tr>
                    <td class="pdf-heading-logo"><x-application-logo variant="pdf" /></td>
                    <td class="pdf-heading-text">
                        <h1>الغربية للدواجن</h1>
                        <h2>@yield('title')</h2>
                        <p class="muted">تاريخ التصدير: {{ now()->format('d/m/Y H:i') }}</p>
                    </td>
                </tr>
            </table>
        </div>
    @endif
    @yield('content')
</body>
</html>
