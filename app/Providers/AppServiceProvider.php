<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::before(function (User $user, string $ability): ?bool {
            if ($ability === 'platform.permission' && $user->isSuperAdmin()) {
                return true;
            }

            return null;
        });

        Gate::define('platform.permission', function (User $user, string $permission): bool {
            return $user->roles()
                ->whereHas('permissions', fn ($query) => $query->where('slug', $permission))
                ->exists();
        });

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('contact', function (Request $request): Limit {
            return Limit::perHour(5)->by(hash('sha256', $request->ip().'|'.Str::lower((string) $request->input('visitor_email'))));
        });

        RateLimiter::for('interactions', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->user()?->id ?? $request->ip());
        });
    }
}
