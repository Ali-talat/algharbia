@extends('layouts.app')
@section('title', 'الأدوار والصلاحيات')
@section('content')
@php
    $canManageRoles = auth()->user()->isSiteCreator()
        || auth()->user()->hasRole(\App\Services\PermissionCatalog::OWNER);
    $resourceLabels = [
        'activity_logs' => 'سجل العمليات',
        'dashboard' => 'لوحة التحكم',
        'database' => 'قاعدة البيانات',
        'edits' => 'التعديلات',
        'parties' => 'العملاء والموردون',
        'payments' => 'سندات الصرف',
        'permissions' => 'إدارة الصلاحيات',
        'products' => 'الأصناف',
        'purchases' => 'المشتريات',
        'receipts' => 'سندات القبض',
        'reports' => 'التقارير',
        'roles' => 'إدارة الأدوار',
        'sales' => 'المبيعات',
        'transfers' => 'التحويلات',
        'treasuries' => 'الخزائن والبنوك',
        'users' => 'إدارة المستخدمين',
        'warehouses' => 'المخازن',
    ];
    $roleLabels = [
        'Site Creator' => 'منشئ الموقع',
        'Owner' => 'المالك',
        'Manager' => 'المدير',
        'Accountant' => 'المحاسب',
        'User' => 'مستخدم عادي',
    ];
@endphp

<div class="permission-page">
    <section class="permission-hero">
        <div class="permission-hero-copy">
            <span class="permission-eyebrow">إدارة الوصول</span>
            <h2>الأدوار والصلاحيات</h2>
            <p>نظّم أدوار المستخدمين وحدّد الإجراءات المسموح بها لكل قسم.</p>
        </div>
        <div class="permission-overview" aria-label="ملخص الأدوار والصلاحيات">
            <div><strong>{{ $roles->count() }}</strong><span>الأدوار</span></div>
            <div><strong>{{ $permissions->count() }}</strong><span>الصلاحيات</span></div>
            <div><strong>{{ count($systemRoles) }}</strong><span>أدوار أساسية</span></div>
        </div>
    </section>

    <nav class="permission-nav" aria-label="التنقل في إدارة الصلاحيات">
        <a href="#permission-roles">الأدوار</a>
        <a href="#permission-catalog">الصلاحيات</a>
        <a href="#permission-create">إضافة دور أو صلاحية</a>
    </nav>

    <section class="permission-create-grid" id="permission-create">
        @if($canManageRoles)
        @can('roles.create')
        <form class="permission-panel role-create-form" method="post" action="{{ route('permissions.roles.store') }}">
            @csrf
            <div class="permission-panel-heading">
                <span class="permission-panel-icon" aria-hidden="true">+</span>
                <div><h3>إنشاء دور</h3><p>أنشئ مجموعة صلاحيات جديدة للمستخدمين.</p></div>
            </div>
            <label class="permission-field">اسم الدور
                <input name="name" value="{{ old('name') }}" maxlength="100" placeholder="مثال: مشرف مخزن" required>
            </label>
            <div class="permission-groups-heading">
                <h4>الصلاحيات المتاحة</h4>
                <span>{{ $permissions->count() }} صلاحية</span>
            </div>
            <div class="permission-group-list">
                @foreach($permissionGroups as $groupKey => $groupPermissions)
                    <details class="permission-group">
                        <summary>
                            <span>{{ $resourceLabels[$groupKey] ?? 'صلاحيات إضافية' }}</span>
                            <small>{{ $groupPermissions->count() }}</small>
                        </summary>
                        <div class="permission-option-list">
                            @foreach($groupPermissions as $permission)
                                @can($permission->name)
                                    <label class="permission-option">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, old('permissions', []), true))>
                                        <span>{{ $permissionLabels[$permission->name] ?? str_replace('.', ' · ', $permission->name) }}</span>
                                    </label>
                                @endcan
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </div>
            <button class="btn role-create-button" type="submit"><span aria-hidden="true">+</span> إنشاء الدور</button>
        </form>
        @endcan
        @endif

        @can('permissions.create')
        <form class="permission-panel permission-create-form" method="post" action="{{ route('permissions.store') }}">
            @csrf
            <div class="permission-panel-heading">
                <span class="permission-panel-icon" aria-hidden="true">+</span>
                <div><h3>إضافة صلاحية</h3><p>أضف صلاحية جديدة بصيغة القسم.الإجراء.</p></div>
            </div>
            <label class="permission-field">اسم الصلاحية
                <input name="name" value="{{ old('name') }}" placeholder="inventory.adjust" required>
            </label>
            <div class="permission-example">
                <strong>أمثلة</strong>
                <code>products.view</code>
                <code>warehouses.edit</code>
            </div>
            <button class="btn permission-submit" type="submit">إضافة الصلاحية</button>
        </form>
        @endcan
    </section>

    <section class="permission-section" id="permission-roles">
        <div class="permission-section-heading">
            <div><h3>الأدوار الحالية</h3><p>راجع الصلاحيات المسندة وعدّل الأدوار المخصصة.</p></div>
            <span class="permission-count">{{ $roles->count() }} دور</span>
        </div>
        <div class="permission-role-grid">
            @forelse($roles as $role)
                @php($protectedRole = in_array($role->name, $systemRoles, true))
                <article class="permission-role-card">
                    <header class="permission-role-heading">
                        <div>
                            <h4>{{ $roleLabels[$role->name] ?? $role->name }}</h4>
                            <code>{{ $role->name }}</code>
                        </div>
                        <span class="permission-role-status {{ $protectedRole ? 'is-protected' : '' }}">
                            {{ $protectedRole ? 'دور أساسي' : 'دور مخصص' }}
                        </span>
                    </header>

                    <details class="permission-assigned">
                        <summary>
                            <span>الصلاحيات المسندة</span>
                            <strong>{{ $role->permissions->count() }}</strong>
                        </summary>
                        @if($role->permissions->isNotEmpty())
                            <div class="permission-chip-list">
                                @foreach($role->permissions as $permission)
                                    <span>{{ $permissionLabels[$permission->name] ?? $permission->name }}</span>
                                @endforeach
                            </div>
                        @else
                            <p class="permission-empty">لا توجد صلاحيات مسندة لهذا الدور.</p>
                        @endif
                    </details>

                    @if($canManageRoles)
                        @can('roles.edit')
                        <form class="permission-role-edit" method="post" action="{{ route('permissions.roles.update', $role) }}">
                            @csrf
                            @method('PUT')
                            <label class="permission-field">اسم الدور
                                <input name="name" value="{{ $role->name }}" maxlength="100" required @readonly($protectedRole)>
                            </label>
                            <h5>تعديل الصلاحيات</h5>
                            <div class="permission-group-list">
                                @foreach($permissionGroups as $groupKey => $groupPermissions)
                                    <details class="permission-group">
                                        <summary>
                                            <span>{{ $resourceLabels[$groupKey] ?? 'صلاحيات إضافية' }}</span>
                                            <small>{{ $groupPermissions->count() }}</small>
                                        </summary>
                                        <div class="permission-option-list">
                                            @foreach($groupPermissions as $permission)
                                                @can($permission->name)
                                                    <label class="permission-option">
                                                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->hasPermissionTo($permission))>
                                                        <span>{{ $permissionLabels[$permission->name] ?? str_replace('.', ' · ', $permission->name) }}</span>
                                                    </label>
                                                @endcan
                                            @endforeach
                                        </div>
                                    </details>
                                @endforeach
                            </div>
                            <button class="btn sm" type="submit">حفظ التعديلات</button>
                        </form>
                        @endcan
                        @if(!$protectedRole)
                        @can('roles.delete')
                        <form class="permission-role-delete" method="post" action="{{ route('permissions.roles.destroy', $role) }}" onsubmit="return confirm('حذف هذا الدور؟')">
                            @csrf
                            @method('DELETE')
                            <button class="btn danger sm" type="submit">حذف الدور</button>
                        </form>
                        @endcan
                        @endif
                    @endif
                </article>
            @empty
                <p class="permission-empty">لا توجد أدوار مسجلة.</p>
            @endforelse
        </div>
    </section>

    <section class="permission-section" id="permission-catalog">
        <div class="permission-section-heading">
            <div><h3>دليل الصلاحيات</h3><p>الصلاحيات مصنّفة حسب القسم لتسهيل مراجعتها.</p></div>
            <span class="permission-count">{{ $permissions->count() }} صلاحية</span>
        </div>
        <div class="permission-catalog">
            @foreach($permissionGroups as $groupKey => $groupPermissions)
                <details class="permission-catalog-group">
                    <summary>
                        <span>{{ $resourceLabels[$groupKey] ?? 'صلاحيات إضافية' }}</span>
                        <small>{{ $groupPermissions->count() }} صلاحية</small>
                    </summary>
                    <div class="permission-catalog-list">
                        @foreach($groupPermissions as $permission)
                            @php($protectedPermission = in_array($permission->name, $systemPermissions, true))
                            <article class="permission-catalog-item">
                                <div class="permission-catalog-copy">
                                    <strong>{{ $permissionLabels[$permission->name] ?? 'صلاحية إضافية' }}</strong>
                                    <code>{{ $permission->name }}</code>
                                </div>
                                <div class="permission-catalog-actions">
                                    @if($protectedPermission)
                                        <span class="permission-role-status is-protected">صلاحية أساسية محمية</span>
                                    @else
                                        @can('permissions.edit')
                                        <form method="post" action="{{ route('permissions.update', $permission) }}">
                                            @csrf
                                            @method('PUT')
                                            <label class="sr-only" for="permission-name-{{ $permission->id }}">اسم الصلاحية</label>
                                            <input id="permission-name-{{ $permission->id }}" name="name" value="{{ $permission->name }}" required>
                                            <button class="btn sm" type="submit">تعديل</button>
                                        </form>
                                        @endcan
                                        @can('permissions.delete')
                                        <form method="post" action="{{ route('permissions.destroy', $permission) }}" onsubmit="return confirm('حذف هذه الصلاحية؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn danger sm" type="submit">حذف</button>
                                        </form>
                                        @endcan
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </details>
            @endforeach
        </div>
    </section>
</div>
@endsection
