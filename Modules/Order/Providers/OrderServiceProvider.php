<?php

declare(strict_types=1);

namespace Modules\Order\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Order\Domain\Contracts\PayableOrders;
use Modules\Order\Domain\Contracts\PlacesOrders;
use Modules\Order\Infrastructure\Services\EloquentPayableOrders;
use Modules\Order\Infrastructure\Services\OrderPlacer;

final class OrderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PlacesOrders::class, OrderPlacer::class);
        $this->app->bind(PayableOrders::class, EloquentPayableOrders::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        RateLimiter::for('orders', fn (Request $request) => Limit::perMinute(60)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));
    }
}
