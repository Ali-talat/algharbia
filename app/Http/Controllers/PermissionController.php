<?php

namespace App\Http\Controllers;

use App\Services\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    public function index(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor->can('permissions.view'), 403);

        $permissions = Permission::orderBy('name')->get();
        $systemRoles = PermissionCatalog::systemRoles();
        $rolesQuery = Role::with('permissions')->orderBy('id');

        if (! $actor->isSiteCreator()) {
            $systemRoles = array_values(array_diff($systemRoles, [PermissionCatalog::SITE_CREATOR]));
            $rolesQuery->where('name', '!=', PermissionCatalog::SITE_CREATOR);
        }

        return view('permissions.index', [
            'roles' => $rolesQuery->get(),
            'permissions' => $permissions,
            'permissionGroups' => $permissions->groupBy(fn (Permission $permission): string => explode('.', $permission->name, 2)[0]),
            'permissionLabels' => PermissionCatalog::definitions(),
            'systemRoles' => $systemRoles,
            'systemPermissions' => PermissionCatalog::all(),
        ]);
    }

    public function storeRole(Request $request)
    {
        $this->authorizeRoleManagement($request);
        abort_unless($request->user()->can('roles.create'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', 'web')],
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);
        $this->authorizePermissionSet($request, $data['permissions'] ?? []);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);
        $this->clearPermissionCache();

        return redirect()->route('permissions.index')->with('ok', 'تم إنشاء الدور.');
    }

    public function updateRole(Request $request, Role $role)
    {
        $this->authorizeRoleManagement($request);
        abort_unless($request->user()->can('roles.edit'), 403);
        $this->hideSiteCreatorRole($request, $role);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role->id)],
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);
        if (in_array($role->name, PermissionCatalog::systemRoles(), true)) {
            abort_unless($data['name'] === $role->name, 403, 'لا يمكن تغيير اسم الدور الأساسي.');
        }
        $this->authorizePermissionSet($request, $data['permissions'] ?? []);

        $role->name = $data['name'];
        $role->save();
        $role->syncPermissions($data['permissions'] ?? []);
        $this->clearPermissionCache();

        return redirect()->route('permissions.index')->with('ok', 'تم تعديل الدور.');
    }

    public function destroyRole(Request $request, Role $role)
    {
        $this->authorizeRoleManagement($request);
        abort_unless($request->user()->can('roles.delete'), 403);
        $this->hideSiteCreatorRole($request, $role);
        abort_if(in_array($role->name, PermissionCatalog::systemRoles(), true), 403, 'الأدوار الأساسية محمية.');

        $role->delete();
        $this->clearPermissionCache();

        return redirect()->route('permissions.index')->with('ok', 'تم حذف الدور.');
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->can('permissions.create'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'regex:/^[a-z][a-z0-9_-]*(\.[a-z][a-z0-9_-]*)+$/', Rule::unique('permissions', 'name')->where('guard_name', 'web')],
        ]);

        Permission::create(['name' => $data['name'], 'guard_name' => 'web']);
        $this->clearPermissionCache();

        return redirect()->route('permissions.index')->with('ok', 'تم إنشاء الصلاحية.');
    }

    public function update(Request $request, Permission $permission)
    {
        abort_unless($request->user()->can('permissions.edit'), 403);
        abort_if(in_array($permission->name, PermissionCatalog::all(), true), 403, 'الصلاحيات الأساسية محمية.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'regex:/^[a-z][a-z0-9_-]*(\.[a-z][a-z0-9_-]*)+$/', Rule::unique('permissions', 'name')->where('guard_name', 'web')->ignore($permission->id)],
        ]);

        $permission->name = $data['name'];
        $permission->save();
        $this->clearPermissionCache();

        return redirect()->route('permissions.index')->with('ok', 'تم تعديل الصلاحية.');
    }

    public function destroy(Request $request, Permission $permission)
    {
        abort_unless($request->user()->can('permissions.delete'), 403);
        abort_if(in_array($permission->name, PermissionCatalog::all(), true), 403, 'الصلاحيات الأساسية محمية.');

        $permission->delete();
        $this->clearPermissionCache();

        return redirect()->route('permissions.index')->with('ok', 'تم حذف الصلاحية.');
    }

    private function authorizePermissionSet(Request $request, array $permissions): void
    {
        foreach ($permissions as $permission) {
            abort_unless($request->user()->can($permission), 403, 'لا يمكنك منح صلاحية لا تملكها.');
        }
    }

    private function clearPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function authorizeRoleManagement(Request $request): void
    {
        $actor = $request->user();
        abort_unless(
            $actor->isSiteCreator() || $actor->hasRole(PermissionCatalog::OWNER),
            403,
            'إدارة الأدوار والصلاحيات متاحة لمنشئ الموقع والمالك فقط.'
        );
    }

    private function hideSiteCreatorRole(Request $request, Role $role): void
    {
        abort_if(
            ! $request->user()->isSiteCreator() && $role->name === PermissionCatalog::SITE_CREATOR,
            404
        );
    }
}
