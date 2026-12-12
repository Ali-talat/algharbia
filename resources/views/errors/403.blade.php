<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>غير مصرح</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="main">
        <section class="card" role="alert">
            <h1>غير مسموح</h1>
            <p>{{ $exception->getMessage() ?: 'ليس لديك صلاحية للوصول إلى هذه الصفحة أو تنفيذ هذا الإجراء.' }}</p>
            <a class="btn" href="{{ route('dashboard') }}">العودة إلى لوحة التحكم</a>
        </section>
    </main>
</body>
</html>
