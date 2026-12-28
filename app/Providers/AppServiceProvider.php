<?php

namespace App\Providers;

use App\Models\Media;
use App\Policies\MediaPolicy;
use App\Services\DisabledPaymentGateway;
use App\Services\Payments\PaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, DisabledPaymentGateway::class);
        if ($path = config('hosting.public_path')) {
            $this->app->usePublicPath($path);
            config(['filesystems.links' => [public_path('storage') => storage_path('app/public')]]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Media::class, MediaPolicy::class);
        RateLimiter::for('admin-login', fn (Request $request): array => [
            Limit::perMinute(10)->by('admin-ip:'.$request->ip()),
            Limit::perMinute(5)->by('admin-account:'.hash('sha256', strtolower((string) $request->input('email')))),
        ]);
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('account:'.hash('sha256', strtolower((string) $request->input('email')))),
        ]);
        RateLimiter::for('media', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?? $request->ip()));

        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
