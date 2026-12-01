<?php

namespace App\Providers;

use App\Support\SecretCipher;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SecretCipher::class, fn () => SecretCipher::fromConfig());

        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            $limit = max(60, (int) config('rpa.rate_limits.api_per_minute', 300));

            return Limit::perMinute($limit)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('artifacts', function (Request $request): Limit {
            $limit = max(60, (int) config('rpa.rate_limits.artifacts_per_minute', 600));

            return Limit::perMinute($limit)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });
    }
}
