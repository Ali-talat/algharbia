<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (PermissionCatalog::rolePermissions() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        $creatorId = config('authorization.site_creator_user_id');
        if ($creatorId !== null && ($creator = User::find($creatorId))) {
            $creator->forceFill(['is_site_creator' => true])->save();
            $creator->syncRoles(PermissionCatalog::SITE_CREATOR);
        }

        foreach (User::with('roles')->get() as $user) {
            if ($user->isSiteCreator() || $user->roles->isNotEmpty()) {
                continue;
            }

            $role = match ($user->role) {
                'admin' => PermissionCatalog::OWNER,
                'accountant' => PermissionCatalog::ACCOUNTANT,
                default => PermissionCatalog::USER,
            };
            $user->syncRoles($role);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
