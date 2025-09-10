<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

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
        // Configure rate limiters for API endpoints
        RateLimiter::for('chat', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
        
        RateLimiter::for('admin', function (Request $request) {
            return Limit::perMinute(120)->by(optional($request->user())->id ?: $request->ip());
        });
        
        RateLimiter::for('dsar', function (Request $request) {
            return Limit::perHour(5)->by($request->ip());
        });
    }
}
