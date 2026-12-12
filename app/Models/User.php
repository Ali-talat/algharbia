<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean', 'is_site_creator' => 'boolean'];
    }

    public function isSiteCreator(): bool
    {
        $configuredId = config('authorization.site_creator_user_id');

        return (bool) $this->getAttribute('is_site_creator')
            || ($configuredId !== null && (string) $this->getKey() === (string) $configuredId);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->hasAnyRole(['Site Creator', 'Owner', 'Manager']);
    }
}
