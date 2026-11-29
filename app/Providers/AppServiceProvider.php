<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(function (User $user, string $token) {
            return rtrim(config('app.frontend_url'), '/')
                .'/reset-password?'
                .http_build_query([
                    'token' => $token,
                    'email' => $user->getEmailForPasswordReset(),
                ]);
        });

        Gate::define('manage-products', function (User $user): bool {
            return $user->role === 'admin';
        });

        Gate::define('manage-categories', function (User $user): bool {
            return $user->role === 'admin';
        });

        Gate::define('manage-orders', function (User $user): bool {
            return $user->role === 'admin';
        });
    }
}
