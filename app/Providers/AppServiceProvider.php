<?php

namespace App\Providers;

use App\Support\PhoneNumber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Resources are wrapped by our own envelope (ApiResponse), not by "data".
        JsonResource::withoutWrapping();

        // Outside production, lazy-loading a relation on a model from a list
        // throws, so N+1 queries are caught by the test suite instead of in use.
        Model::preventLazyLoading(! $this->app->isProduction());

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // General API traffic.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Login / register: brute-force protection per phone number + IP.
        RateLimiter::for('auth', function (Request $request) {
            $phone = PhoneNumber::normalize((string) $request->input('phone')) ?? 'unknown';

            return Limit::perMinute(5)->by($phone.'|'.$request->ip());
        });
    }
}
