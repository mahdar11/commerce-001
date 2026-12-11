<?php

declare(strict_types=1);

namespace Modules\Shipping\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use LogicException;
use Modules\Order\Domain\Events\OrderPaid;
use Modules\Order\Domain\Events\OrderPersonalDataErased;
use Modules\Shipping\Console\ImportShippingLocations;
use Modules\Shipping\Console\SyncShipmentTracking;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\Shipments;
use Modules\Shipping\Domain\Contracts\ShippingLabels;
use Modules\Shipping\Domain\Contracts\ShippingLocations;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\ShippingQuoter;
use Modules\Shipping\Domain\Exceptions\QuoteRejected;
use Modules\Shipping\Infrastructure\Couriers\FlatRateProvider;
use Modules\Shipping\Infrastructure\Couriers\JneProvider;
use Modules\Shipping\Infrastructure\Jobs\SyncJneTrackingJob;
use Modules\Shipping\Infrastructure\Listeners\EraseShipmentPersonalData;
use Modules\Shipping\Infrastructure\Listeners\QueueAwbWhenOrderPaid;
use Modules\Shipping\Infrastructure\Services\EloquentShipments;
use Modules\Shipping\Infrastructure\Services\EloquentShippingLocations;
use Modules\Shipping\Infrastructure\Services\PdfShippingLabels;
use Modules\Shipping\Infrastructure\Services\ProviderShippingQuoter;

final class ShippingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ShippingLocations::class, EloquentShippingLocations::class);
        $this->app->bind(ShippingQuoter::class, ProviderShippingQuoter::class);
        $this->app->bind(Shipments::class, EloquentShipments::class);
        $this->app->bind(ShippingLabels::class, PdfShippingLabels::class);

        $this->app->bind(ShippingProvider::class, function (Application $app): ShippingProvider {
            $driver = $app->make('config')->get('shipping.driver');

            return match ($driver) {
                'jne' => $app->make(JneProvider::class),
                // FSD §6: tanpa tarif JNE checkout diblokir; tarif tetap tidak boleh dipakai pembeli sungguhan.
                'flat' => $app->environment('production')
                    ? throw new LogicException('SHIPPING_DRIVER=flat hanya untuk development; production wajib memakai jne.')
                    : $app->make(FlatRateProvider::class),
                default => throw new LogicException('SHIPPING_DRIVER tidak dikenal: '.(is_scalar($driver) ? (string) $driver : gettype($driver)).'.'),
            };
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'shipping');

        if ($this->app->runningInConsole()) {
            $this->commands([ImportShippingLocations::class, SyncShipmentTracking::class]);

            // FSD §6: tracking tiap 2 jam.
            $this->app->booted(function (): void {
                $this->app->make(Schedule::class)->job(new SyncJneTrackingJob, 'shipping')->everyTwoHours();
            });
        }

        Event::listen(OrderPaid::class, QueueAwbWhenOrderPaid::class);
        Event::listen(OrderPersonalDataErased::class, EraseShipmentPersonalData::class);

        // Pencarian dipanggil saat pembeli mengetik (debounce di frontend).
        RateLimiter::for('locations', fn (Request $request) => Limit::perMinute(60)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));

        // FSD §10: quotes 30/menit per user.
        RateLimiter::for('shipping-quotes', fn (Request $request) => Limit::perMinute(30)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if (! $handler instanceof Handler) {
                return;
            }

            $handler->renderable(function (QuoteRejected $e) {
                throw ValidationException::withMessages([$e->field => $e->getMessage()]);
            });

            // API: 503 dengan pesan ramah. Halaman Inertia: tampil sebagai error form "shipping".
            $handler->renderable(function (ShippingUnavailable $e, Request $request) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => $e->getMessage()], 503);
                }

                throw ValidationException::withMessages(['shipping' => $e->getMessage()]);
            });
        });
    }
}
