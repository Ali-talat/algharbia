@extends('layouts.app')
@section('title', 'حسابي')
@section('content')
@php
    $roleLabels = [
        'Site Creator' => 'منشئ الموقع',
        'Owner' => 'المالك',
        'Manager' => 'المدير',
        'Accountant' => 'المحاسب',
        'User' => 'مستخدم عادي',
    ];
    $roleNames = $user->getRoleNames()->map(fn ($role) => $roleLabels[$role] ?? $role);
@endphp
<section class="account-profile-card">
    <header class="account-profile-header">
        <span class="account-profile-avatar" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
        <div>
            <span class="account-profile-eyebrow">إعدادات الحساب</span>
            <h2>حسابي</h2>
            <p>حدّث اسمك وبريدك الإلكتروني أو غيّر كلمة المرور.</p>
        </div>
    </header>

    <form class="account-profile-form" method="post" action="{{ route('account.update') }}">
        @csrf
        @method('PUT')
        <div class="account-profile-form-grid">
            <label>الاسم
                <input name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="100" required>
            </label>
            <label>البريد الإلكتروني
                <input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="255" required>
            </label>
        </div>

        <div class="account-password-section">
            <div class="account-password-heading">
                <h3>تغيير كلمة المرور</h3>
                <p>اترك الحقول فارغة إذا لم ترغب في تغييرها.</p>
            </div>
            <div class="account-profile-form-grid">
                <label>كلمة المرور الحالية
                    <input type="password" name="current_password" autocomplete="current-password">
                </label>
                <label>كلمة المرور الجديدة
                    <input type="password" name="password" minlength="8" autocomplete="new-password">
                    <small>يجب ألا تقل عن 8 أحرف.</small>
                </label>
                <label>تأكيد كلمة المرور الجديدة
                    <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password">
                </label>
            </div>
        </div>

        <div class="account-profile-actions">
            <button class="btn account-save-button" type="submit">حفظ التعديلات</button>
        </div>
    </form>

    <dl class="account-profile-details">
        <div>
            <dt>الدور</dt>
            <dd>
                @forelse($roleNames as $role)
                    <span class="account-role-badge">{{ $role }}</span>
                @empty
                    <span class="muted">بدون دور</span>
                @endforelse
            </dd>
        </div>
        <div><dt>حالة الحساب</dt><dd><span class="badge {{ $user->active ? '' : 'off' }}">{{ $user->active ? 'مفعل' : 'معطل' }}</span></dd></div>
    </dl>
</section>
@endsection
