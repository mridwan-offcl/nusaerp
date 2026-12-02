<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        Paginator::defaultView('partials.pagination');

        // Setiap permission di config/permissions.php otomatis menjadi Gate.
        foreach (array_keys(config('permissions.permissions')) as $permission) {
            Gate::define($permission, fn ($user) => $user->hasPermission($permission));
        }

        if (config('app.env') === 'production' && (bool) setting('force_https', 0)) {
            URL::forceScheme('https');
        }
    }
}
