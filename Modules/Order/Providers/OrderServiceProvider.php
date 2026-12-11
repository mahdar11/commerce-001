<?php

declare(strict_types=1);

namespace Modules\Order\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Customer\Domain\Contracts\AccountDeletionBlocker;
use Modules\Customer\Domain\Events\CustomerDeleted;
use Modules\Order\Console\AutoCompleteOrders;
use Modules\Order\Console\EraseExpiredPersonalData;
use Modules\Order\Console\ExpireUnpaidOrders;
use Modules\Order\Domain\Contracts\OrderLifecycle;
use Modules\Order\Domain\Contracts\OrderSummaries;
use Modules\Order\Domain\Contracts\OrderWorkload;
use Modules\Order\Domain\Contracts\PayableOrders;
use Modules\Order\Domain\Contracts\PlacesOrders;
use Modules\Order\Domain\Contracts\SalesFigures;
use Modules\Order\Domain\Contracts\SalesRanking;
use Modules\Order\Domain\Contracts\ShippableOrders;
use Modules\Order\Infrastructure\Listeners\ApplyDeliveryOutcome;
use Modules\Order\Infrastructure\Listeners\ArchiveOrdersOfDeletedCustomer;
use Modules\Order\Infrastructure\Queries\AdminOrderWorkload;
use Modules\Order\Infrastructure\Queries\EloquentSalesFigures;
use Modules\Order\Infrastructure\Services\EloquentOrderSummaries;
use Modules\Order\Infrastructure\Services\EloquentPayableOrders;
use Modules\Order\Infrastructure\Services\EloquentSalesRanking;
use Modules\Order\Infrastructure\Services\EloquentShippableOrders;
use Modules\Order\Infrastructure\Services\OngoingOrdersBlockDeletion;
use Modules\Order\Infrastructure\Services\OrderPlacer;
use Modules\Order\Infrastructure\Services\StateMachineOrderLifecycle;
use Modules\Shipping\Domain\Events\ShipmentDelivered;
use Modules\Shipping\Domain\Events\ShipmentDeliveryFailed;

final class OrderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PlacesOrders::class, OrderPlacer::class);
        $this->app->bind(PayableOrders::class, EloquentPayableOrders::class);
        $this->app->bind(ShippableOrders::class, EloquentShippableOrders::class);
        $this->app->bind(OrderSummaries::class, EloquentOrderSummaries::class);
        $this->app->bind(OrderLifecycle::class, StateMachineOrderLifecycle::class);
        $this->app->bind(SalesRanking::class, EloquentSalesRanking::class);
        $this->app->bind(SalesFigures::class, EloquentSalesFigures::class);
        $this->app->bind(OrderWorkload::class, AdminOrderWorkload::class);
        $this->app->tag(OngoingOrdersBlockDeletion::class, AccountDeletionBlocker::TAG);
    }

    public function boot(): void
    {
        Event::listen([ShipmentDelivered::class, ShipmentDeliveryFailed::class], ApplyDeliveryOutcome::class);
        Event::listen(CustomerDeleted::class, ArchiveOrdersOfDeletedCustomer::class);

        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
        $this->loadRoutesFrom(__DIR__.'/../Http/admin.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'order');

        if ($this->app->runningInConsole()) {
            $this->commands([ExpireUnpaidOrders::class, AutoCompleteOrders::class, EraseExpiredPersonalData::class]);

            $this->app->booted(function (): void {
                $schedule = $this->app->make(Schedule::class);
                $schedule->command('orders:expire-unpaid')->everyMinute()->withoutOverlapping();
                // FSD §11: harian 01:00 WIB.
                $schedule->command('orders:auto-complete')->dailyAt('01:00')->timezone('Asia/Jakarta')->withoutOverlapping();
                $schedule->command('orders:erase-expired-personal-data')->dailyAt('02:00')->timezone('Asia/Jakarta')->withoutOverlapping();
            });
        }

        RateLimiter::for('orders', fn (Request $request) => Limit::perMinute(60)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));
    }
}
