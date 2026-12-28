<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول — الغربية للدواجن</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
<main class="login-shell">
    <section class="login-card" aria-labelledby="login-title">
        <div class="login-brand">
            <div class="login-mark"><x-application-logo variant="colored" /></div>
            <div>
                <p class="login-kicker">النظام المحاسبي</p>
                <h1 id="login-title">الغربية للدواجن</h1>
            </div>
        </div>

        <div class="login-heading">
            <h2>مرحباً بك</h2>
            <p>سجّل الدخول للوصول إلى لوحة التحكم</p>
        </div>

        @if($errors->any())
            <div class="login-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('login') }}" class="login-form">
            @csrf

            <label class="login-label" for="email">البريد الإلكتروني</label>
            <div class="login-field">
                <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5v-11Zm2.1.5 5.9 4.5L17.9 7H6.1Zm11.9 2.2-5.7 4.35a1.5 1.5 0 0 1-1.8 0L4.9 9.2v8.3c0 .33.27.6.6.6h13c.33 0 .6-.27.6-.6V9.2Z"/>
                </svg>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" required autofocus autocomplete="email">
            </div>

            <label class="login-label" for="password">كلمة المرور</label>
            <div class="login-field">
                <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M17 9V7a5 5 0 0 0-10 0v2H5.5A1.5 1.5 0 0 0 4 10.5v8A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-8A1.5 1.5 0 0 0 18.5 9H17Zm-8-2a3 3 0 0 1 6 0v2H9V7Zm9 11H6v-7h12v7Zm-7-5.5a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Z"/>
                </svg>
                <input id="password" type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                <button type="button" class="password-toggle" id="password-toggle" aria-label="إظهار كلمة المرور" aria-pressed="false" title="إظهار كلمة المرور">
                    <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 5c5.5 0 9.5 5.1 10 6-.5.9-4.5 6-10 6S2.5 11.9 2 11c.5-.9 4.5-6 10-6Zm0 2c-3.7 0-6.7 3.1-7.9 4 1.2.9 4.2 4 7.9 4s6.7-3.1 7.9-4C18.7 10.1 15.7 7 12 7Zm0 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4Z"/>
                    </svg>
                </button>
            </div>

            <label class="login-remember">
                <input type="checkbox" name="remember" value="1">
                <span>تذكرني على هذا الجهاز</span>
            </label>

            <button type="submit" class="login-submit">
                <span>تسجيل الدخول</span>
                <span aria-hidden="true">←</span>
            </button>
        </form>
    </section>
</main>

<script>
    const password = document.getElementById('password');
    const toggle = document.getElementById('password-toggle');

    toggle.addEventListener('click', function () {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        toggle.setAttribute('aria-label', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        toggle.setAttribute('title', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        toggle.classList.toggle('is-visible', show);
    });
</script>
</body>
</html>
