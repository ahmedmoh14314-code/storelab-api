<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Prometheus\CollectorRegistry;
use Prometheus\Storage\InMemory;
use Prometheus\Storage\Redis as RedisAdapter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One Prometheus registry per request, shared by the metrics middleware and /metrics.
        $this->app->singleton(CollectorRegistry::class, function () {
            $storage = config('metrics.storage') === 'memory'
                ? new InMemory()
                : new RedisAdapter([
                    'host' => config('database.redis.default.host', 'redis'),
                    'port' => (int) config('database.redis.default.port', 6379),
                    'password' => config('database.redis.default.password'),
                ]);

            return new CollectorRegistry($storage);
        });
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
