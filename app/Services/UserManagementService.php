<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserManagementService
{
    private const ROLE_RANKS = [
        PermissionCatalog::SITE_CREATOR => 5,
        PermissionCatalog::OWNER => 4,
        PermissionCatalog::MANAGER => 3,
        PermissionCatalog::ACCOUNTANT => 2,
        PermissionCatalog::USER => 1,
    ];

    public function visibleUsers(User $actor): Collection
    {
        $query = User::with('roles')->orderBy('id');

        if (! $actor->isSiteCreator()) {
            $creatorId = config('authorization.site_creator_user_id');
            if ($creatorId !== null) {
                $query->whereKeyNot($creatorId);
            }
            $query->where('is_site_creator', false);
            $query->whereDoesntHave('roles', fn ($roles) => $roles->where('name', PermissionCatalog::SITE_CREATOR));
        }

        return $query->get();
    }

    public function assignableRoles(User $actor): Collection
    {
        return Role::with('permissions')
            ->where('guard_name', 'web')
            ->where('name', '!=', PermissionCatalog::SITE_CREATOR)
            ->orderBy('id')
            ->get()
            ->filter(fn (Role $role): bool => $this->canAssignRole($actor, $role))
            ->values();
    }

    public function create(User $actor, array $data): User
    {
        $this->authorize($actor, 'users.create');
        $roleName = $this->validatedRole($actor, (string) $data['role']);
        unset($data['role']);
        $data['role'] = in_array($roleName, [PermissionCatalog::SITE_CREATOR, PermissionCatalog::OWNER, PermissionCatalog::MANAGER], true)
            ? 'admin'
            : 'accountant';

        $user = User::create($data);
        $user->syncRoles($roleName);

        return $user;
    }

    public function update(User $actor, User $target, array $data): User
    {
        $this->authorize($actor, 'users.edit');
        $this->protectSiteCreator($actor, $target);

        if (array_key_exists('active', $data) && (bool) $data['active'] !== (bool) $target->active) {
            $this->authorize($actor, 'users.activate');
            abort_if(
                $target->isSiteCreator() && ! $data['active'] && ! $actor->hasRole(PermissionCatalog::OWNER),
                403,
                'لا يمكن تعطيل حساب منشئ الموقع.'
            );
        }

        $roleName = array_key_exists('role', $data) ? $this->validatedRole($actor, (string) $data['role']) : null;
        if ($target->isSiteCreator() && $roleName !== null && $roleName !== PermissionCatalog::SITE_CREATOR && ! $actor->hasRole(PermissionCatalog::OWNER)) {
            throw ValidationException::withMessages(['role' => 'لا يمكن تغيير دور منشئ الموقع.']);
        }

        $attributes = array_intersect_key($data, array_flip(['name', 'email', 'password', 'active']));
        if (empty($attributes['password'])) {
            unset($attributes['password']);
        }
        $target->fill($attributes);
        $target->save();

        if ($roleName !== null) {
            $target->syncRoles($roleName);
            $target->role = in_array($roleName, [PermissionCatalog::SITE_CREATOR, PermissionCatalog::OWNER, PermissionCatalog::MANAGER], true)
                ? 'admin'
                : 'accountant';
            $target->save();
        }

        return $target->refresh()->load('roles');
    }

    public function delete(User $actor, User $target): void
    {
        $this->authorize($actor, 'users.delete');
        abort_if($target->isSiteCreator(), 403, 'لا يمكن حذف حساب منشئ الموقع.');
        abort_if($actor->is($target), 403, 'لا يمكن حذف حسابك أثناء تسجيل الدخول.');

        $target->delete();
    }

    private function validatedRole(User $actor, string $roleName): string
    {
        $this->authorize($actor, 'users.assign_roles');

        if ($roleName === PermissionCatalog::SITE_CREATOR) {
            throw ValidationException::withMessages(['role' => 'الدور المحدد غير مسموح به.']);
        }

        $role = Role::with('permissions')->where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        abort_unless($this->canAssignRole($actor, $role), 403, 'لا يمكنك إسناد دور أعلى من صلاحياتك.');

        return $roleName;
    }

    private function protectSiteCreator(User $actor, User $target): void
    {
        abort_if(
            $target->isSiteCreator() && ! $actor->isSiteCreator() && ! $actor->hasRole(PermissionCatalog::OWNER),
            403,
            'لا يمكن الوصول إلى حساب منشئ الموقع.'
        );
    }

    private function canAssignRole(User $actor, Role $role): bool
    {
        $actorRank = max(array_map(
            static fn (string $name): int => self::ROLE_RANKS[$name] ?? 0,
            $actor->getRoleNames()->all() ?: ['']
        ));
        $targetRank = self::ROLE_RANKS[$role->name] ?? 0;

        if ($targetRank > 0) {
            return $actor->isSiteCreator() || $targetRank <= $actorRank;
        }

        return $role->permissions->every(fn ($permission): bool => $actor->can($permission->name));
    }

    private function authorize(User $actor, string $permission): void
    {
        abort_unless($actor->can($permission), 403, 'ليس لديك صلاحية لتنفيذ هذا الإجراء.');
    }
}
