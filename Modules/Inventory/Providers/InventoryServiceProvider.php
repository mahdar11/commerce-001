<?php

declare(strict_types=1);

namespace Modules\Inventory\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Inventory\Console\ReleaseExpiredReservations;
use Modules\Inventory\Domain\Contracts\ReleasesExpiredReservations;
use Modules\Inventory\Domain\Contracts\ReservesStock;
use Modules\Inventory\Infrastructure\Services\StockReleaser;
use Modules\Inventory\Infrastructure\Services\StockReserver;

final class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReservesStock::class, StockReserver::class);
        $this->app->bind(ReleasesExpiredReservations::class, StockReleaser::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([ReleaseExpiredReservations::class]);

            $this->app->booted(function (): void {
                $this->app->make(Schedule::class)
                    ->command('inventory:release-expired')
                    ->everyMinute()
                    ->withoutOverlapping();
            });
        }
    }
}
