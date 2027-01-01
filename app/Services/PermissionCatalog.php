<?php

namespace App\Services;

final class PermissionCatalog
{
    public const SITE_CREATOR = 'Site Creator';

    public const OWNER = 'Owner';

    public const MANAGER = 'Manager';

    public const ACCOUNTANT = 'Accountant';

    public const USER = 'User';

    public static function definitions(): array
    {
        $permissions = [
            'dashboard.view' => 'عرض لوحة التحكم',
            'database.backup' => 'تنزيل نسخة احتياطية من قاعدة البيانات',
            'edits.view' => 'عرض التعديلات',
            'activity_logs.view' => 'عرض سجل العمليات',
            'reports.view' => 'عرض التقارير',
        ];

        foreach ([
            'parties' => 'العملاء والموردون',
            'products' => 'الأصناف',
            'warehouses' => 'المخازن',
            'treasuries' => 'الخزائن والبنوك',
            'sales' => 'المبيعات',
            'purchases' => 'المشتريات',
            'receipts' => 'سندات القبض',
            'payments' => 'سندات الصرف',
            'transfers' => 'التحويلات',
        ] as $resource => $label) {
            foreach (['view' => 'عرض', 'create' => 'إضافة', 'edit' => 'تعديل', 'delete' => 'حذف'] as $action => $actionLabel) {
                $permissions["{$resource}.{$action}"] = "{$actionLabel} {$label}";
            }
        }

        foreach ([
            'users' => ['view' => 'عرض المستخدمين', 'create' => 'إضافة المستخدمين', 'edit' => 'تعديل المستخدمين', 'delete' => 'حذف المستخدمين', 'assign_roles' => 'إسناد الأدوار', 'activate' => 'تفعيل وتعطيل المستخدمين'],
            'roles' => ['view' => 'عرض الأدوار', 'create' => 'إنشاء الأدوار', 'edit' => 'تعديل الأدوار', 'delete' => 'حذف الأدوار'],
            'permissions' => ['view' => 'عرض الصلاحيات', 'create' => 'إنشاء الصلاحيات', 'edit' => 'تعديل الصلاحيات', 'delete' => 'حذف الصلاحيات'],
        ] as $resource => $actions) {
            foreach ($actions as $action => $label) {
                $permissions["{$resource}.{$action}"] = $label;
            }
        }

        return $permissions;
    }

    public static function all(): array
    {
        return array_keys(self::definitions());
    }

    public static function rolePermissions(): array
    {
        $all = self::all();
        $management = array_filter($all, static fn (string $permission): bool => preg_match('/^(users|roles|permissions)\./', $permission) === 1);
        $operational = array_values(array_diff($all, array_merge($management, ['database.backup'])));
        $owner = $all;
        $editable = ['parties', 'products', 'warehouses', 'treasuries', 'sales', 'purchases', 'receipts', 'payments'];
        $readable = ['parties', 'products', 'warehouses', 'treasuries', 'sales', 'purchases', 'receipts', 'payments', 'transfers'];
        $accountant = ['dashboard.view', 'edits.view', 'reports.view'];
        $user = $accountant;

        foreach ($readable as $resource) {
            $accountant[] = "{$resource}.view";
            $user[] = "{$resource}.view";
        }
        foreach ($editable as $resource) {
            $accountant[] = "{$resource}.create";
            $accountant[] = "{$resource}.edit";
        }

        return [
            self::SITE_CREATOR => $all,
            self::OWNER => $owner,
            self::MANAGER => $operational,
            self::ACCOUNTANT => array_values(array_unique($accountant)),
            self::USER => array_values(array_unique($user)),
        ];
    }

    public static function systemRoles(): array
    {
        return array_keys(self::rolePermissions());
    }
}
