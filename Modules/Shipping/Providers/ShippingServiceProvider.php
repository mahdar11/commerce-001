<?php

declare(strict_types=1);

namespace Modules\Shipping\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Shipping\Console\ImportShippingLocations;
use Modules\Shipping\Domain\Contracts\ShippingLocations;
use Modules\Shipping\Infrastructure\Services\EloquentShippingLocations;

final class ShippingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ShippingLocations::class, EloquentShippingLocations::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([ImportShippingLocations::class]);
        }

        // Pencarian dipanggil saat pembeli mengetik (debounce di frontend).
        RateLimiter::for('locations', fn (Request $request) => Limit::perMinute(60)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));
    }
}
