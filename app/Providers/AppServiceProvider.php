<?php

namespace App\Providers;

use App\Models\Shipment;
use App\Models\User;
use App\Policies\ShipmentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::policy(Shipment::class, ShipmentPolicy::class);

        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('manage-carriers', fn (User $user) => $user->isAdmin());
        Gate::define('manage-locations', fn (User $user) => $user->isAdmin());
        Gate::define('view-audit-logs', fn (User $user) => $user->isAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        Gate::define('manage-shipments', fn (User $user) => $user->isOperator());
        Gate::define('manage-tracking', fn (User $user) => $user->isOperator());
        Gate::define('manage-exceptions', fn (User $user) => $user->isOperator());
    }
}
