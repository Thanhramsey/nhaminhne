<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('manage-space', fn ($user, string $role) => $role === 'owner');
        Gate::define('write-finance', fn ($user, string $role, ?int $creator = null) => $role === 'owner' || ($role === 'member' && ($creator === null || $creator === $user->id)));
        Gate::define('participate', fn ($user, string $role) => in_array($role, ['member', 'owner'], true));
        Gate::define('write-event', fn ($user, string $role, ?int $creator = null) => $role === 'owner' || ($role === 'member' && (! $creator || $creator === $user->id)));
        Sanctum::getAccessTokenFromRequestUsing(fn () => null);
    }
}
