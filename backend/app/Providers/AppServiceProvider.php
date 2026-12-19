<?php

namespace App\Providers;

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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('patient-login', function (Request $request) {
            return Limit::perMinute(5)->by('patient-login:'.$request->ip())
                ->response(fn (Request $request, array $headers) => response()->json([
                    'success' => false, 'message' => 'حاول مجددًا بعد قليل.',
                    'error_code' => 'TOO_MANY_ATTEMPTS', 'errors' => (object) [],
                ], 429, $headers));
        });
    }
}
