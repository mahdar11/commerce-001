<?php

declare(strict_types=1);

namespace Modules\Customer\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

final class CustomerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        // FSD §10: login 5/menit per email+IP, sama dengan admin (AC-11).
        RateLimiter::for('customer-login', fn (Request $request) => Limit::perMinute(5)->by(
            Str::lower((string) $request->input('email')).'|'.$request->ip(),
        ));

        // Menahan pendaftaran massal dari satu IP.
        RateLimiter::for('customer-register', fn (Request $request) => Limit::perMinute(10)->by((string) $request->ip()));
    }
}
