<?php

namespace App\Providers;

use App\Support\Access;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Super-admins can do everything; returning null lets normal
        // permission checks decide for everyone else.
        Gate::before(fn ($user) => $user->hasRole(Access::SUPER_ADMIN) ? true : null);
    }
}
