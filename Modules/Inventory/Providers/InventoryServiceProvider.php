<?php

declare(strict_types=1);

namespace Modules\Inventory\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Catalog\Domain\Events\VariantRemoved;
use Modules\Catalog\Domain\Events\VariantsGenerated;
use Modules\Inventory\Console\ReleaseExpiredReservations;
use Modules\Inventory\Domain\Contracts\AdjustsStock;
use Modules\Inventory\Domain\Contracts\CommitsOrderReservations;
use Modules\Inventory\Domain\Contracts\ReceivesStock;
use Modules\Inventory\Domain\Contracts\ReleasesExpiredReservations;
use Modules\Inventory\Domain\Contracts\ReleasesOrderReservations;
use Modules\Inventory\Domain\Contracts\ReservesStock;
use Modules\Inventory\Domain\Contracts\StockAlerts;
use Modules\Inventory\Domain\Contracts\StockAvailability;
use Modules\Inventory\Infrastructure\Listeners\CreateStockForNewVariants;
use Modules\Inventory\Infrastructure\Listeners\RemoveStockForRemovedVariant;
use Modules\Inventory\Infrastructure\Queries\AdminStockQuery;
use Modules\Inventory\Infrastructure\Services\StockAdjuster;
use Modules\Inventory\Infrastructure\Services\StockAvailabilityQuery;
use Modules\Inventory\Infrastructure\Services\StockCommitter;
use Modules\Inventory\Infrastructure\Services\StockReceiver;
use Modules\Inventory\Infrastructure\Services\StockReleaser;
use Modules\Inventory\Infrastructure\Services\StockReserver;

final class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReservesStock::class, StockReserver::class);
        $this->app->bind(CommitsOrderReservations::class, StockCommitter::class);
        $this->app->bind(ReleasesExpiredReservations::class, StockReleaser::class);
        $this->app->bind(ReleasesOrderReservations::class, StockReleaser::class);
        $this->app->bind(StockAvailability::class, StockAvailabilityQuery::class);
        $this->app->bind(StockAlerts::class, AdminStockQuery::class);
        $this->app->bind(ReceivesStock::class, StockReceiver::class);
        $this->app->bind(AdjustsStock::class, StockAdjuster::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/admin.php');

        Event::listen(VariantsGenerated::class, CreateStockForNewVariants::class);
        Event::listen(VariantRemoved::class, RemoveStockForRemovedVariant::class);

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
