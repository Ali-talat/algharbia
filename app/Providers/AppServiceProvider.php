<?php

namespace App\Providers;

use App\Models\User;
use App\Services\PermissionCatalog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Gate::before(static function ($user): ?bool {
            if (! ($user instanceof User)) {
                return null;
            }

            return $user->isSiteCreator() || $user->hasRole(PermissionCatalog::OWNER)
                ? true
                : null;
        });
    }
}
