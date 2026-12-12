@extends('layouts.app')
@section('title', 'إدارة المستخدمين')
@section('content')
@php
    $roleLabels = [
        'Site Creator' => 'منشئ الموقع',
        'Owner' => 'المالك',
        'Manager' => 'المدير',
        'Accountant' => 'المحاسب',
        'User' => 'مستخدم عادي',
    ];
@endphp

<div class="user-management-page">
    <section class="user-management-hero">
        <div>
            <span class="user-management-eyebrow">إدارة الحسابات</span>
            <h2>المستخدمون</h2>
            <p>أدر حسابات المستخدمين وأدوارهم وحالة تفعيلهم من مكان واحد.</p>
        </div>
        <div class="user-management-stats" aria-label="ملخص حسابات المستخدمين">
            <div><strong>{{ $users->count() }}</strong><span>إجمالي الحسابات</span></div>
            <div><strong>{{ $users->where('active', true)->count() }}</strong><span>حسابات مفعلة</span></div>
            <div><strong>{{ $users->where('active', false)->count() }}</strong><span>حسابات معطلة</span></div>
        </div>
    </section>

    <nav class="user-management-nav" aria-label="التنقل في إدارة المستخدمين">
        @can('users.create')<a href="#user-create">إضافة مستخدم</a>@endcan
        <a href="#user-list">قائمة المستخدمين</a>
    </nav>

    @can('users.create')
    <section class="user-create-card" id="user-create">
        <div class="user-section-heading">
            <div class="user-section-icon" aria-hidden="true">+</div>
            <div><h3>إضافة مستخدم</h3><p>أدخل بيانات الحساب وحدد الدور المناسب.</p></div>
        </div>
        <form class="user-create-form" method="post" action="{{ route('users.store') }}">
            @csrf
            <div class="user-create-fields">
                <label>الاسم
                    <input name="name" value="{{ old('name') }}" autocomplete="name" required>
                </label>
                <label>البريد الإلكتروني
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                </label>
                <label>كلمة المرور
                    <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                    <small>يجب ألا تقل عن 8 أحرف.</small>
                </label>
                <label>الدور
                    <select name="role" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" @selected(old('role') === $role->name)>{{ $roleLabels[$role->name] ?? $role->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="user-create-actions">
                <span>يمكن تعديل حالة الحساب والدور لاحقًا حسب صلاحياتك.</span>
                <button class="btn user-create-submit" type="submit"><span aria-hidden="true">+</span> إضافة المستخدم</button>
            </div>
        </form>
    </section>
    @endcan

    <section class="user-list-card" id="user-list">
        <div class="user-list-heading">
            <div><h3>قائمة المستخدمين</h3><p>الحسابات التي يمكنك الاطلاع عليها وإدارتها.</p></div>
            <span class="user-list-count">{{ $users->count() }} حساب</span>
        </div>
        <div class="user-table-wrap">
            <table class="user-table">
                <thead>
                    <tr>
                        <th>المستخدم</th>
                        <th>الدور</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        @php
                            $userRoles = $user->getRoleNames()->map(fn ($roleName) => $roleLabels[$roleName] ?? $roleName);
                        @endphp
                        <tr>
                            <td>
                                <div class="user-identity">
                                    <span class="user-avatar" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                                    <span class="user-identity-copy">
                                        <strong>{{ $user->name }}</strong>
                                        <span>{{ $user->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="user-role-list">
                                    @forelse($userRoles as $roleName)
                                        <span class="user-role-badge">{{ $roleName }}</span>
                                    @empty
                                        <span class="muted">بدون دور</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                <span class="user-status-badge {{ $user->active ? 'is-active' : 'is-inactive' }}">
                                    <span aria-hidden="true"></span>{{ $user->active ? 'مفعل' : 'معطل' }}
                                </span>
                            </td>
                            <td>
                                <div class="user-row-actions">
                                    @can('users.edit')
                                        @if(!$user->isSiteCreator() || auth()->user()->isSiteCreator())
                                            <form class="user-edit-form" method="post" action="{{ route('users.update', $user) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="name" value="{{ $user->name }}">
                                                <input type="hidden" name="email" value="{{ $user->email }}">
                                                <select name="role" aria-label="دور {{ $user->name }}" @disabled($user->isSiteCreator())>
                                                    @foreach($roles as $role)
                                                        <option value="{{ $role->name }}" @selected($user->hasRole($role->name))>{{ $roleLabels[$role->name] ?? $role->name }}</option>
                                                    @endforeach
                                                </select>
                                                @if(!$user->isSiteCreator())
                                                    <label class="user-active-toggle">
                                                        <input type="hidden" name="active" value="0">
                                                        <input type="checkbox" name="active" value="1" @checked($user->active)>
                                                        <span>مفعل</span>
                                                    </label>
                                                    <button class="btn sm user-row-save-button" type="submit">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>
                                                        <span>حفظ</span>
                                                    </button>
                                                @else
                                                    <span class="user-protected-label">حساب محمي</span>
                                                @endif
                                            </form>
                                        @endif
                                    @endcan
                                    @can('users.delete')
                                        @if(!$user->isSiteCreator() && !auth()->user()->is($user))
                                            <form class="user-delete-form" method="post" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn sm user-row-delete-button" type="submit">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"></path></svg>
                                                    <span>حذف</span>
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                    @if(!$user->isSiteCreator() && !auth()->user()->can('users.edit') && !auth()->user()->can('users.delete'))
                                        <span class="muted">عرض فقط</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="user-empty" colspan="4">لا يوجد مستخدمون لعرضهم.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
