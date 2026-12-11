<?php

declare(strict_types=1);

namespace Modules\Payment\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Order\Domain\Events\OrderCancelled;
use Modules\Order\Domain\Events\OrderExpired;
use Modules\Order\Domain\Events\OrderPersonalDataErased;
use Modules\Payment\Console\PruneRejectedCallbacks;
use Modules\Payment\Console\RetryCallbacks;
use Modules\Payment\Domain\Contracts\PaymentReceipts;
use Modules\Payment\Domain\Contracts\StartsPayments;
use Modules\Payment\Domain\Contracts\UnprocessedPayments;
use Modules\Payment\Domain\Gateway\PaymentGateway;
use Modules\Payment\Infrastructure\Listeners\ErasePaymentPersonalData;
use Modules\Payment\Infrastructure\Listeners\ExpireOpenInvoices;
use Modules\Payment\Infrastructure\Services\CallbackUnprocessedPayments;
use Modules\Payment\Infrastructure\Services\EloquentPaymentReceipts;
use Modules\Payment\Infrastructure\Services\InvoicePaymentStarter;
use Modules\Payment\Infrastructure\Xendit\XenditInvoiceGateway;

final class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, XenditInvoiceGateway::class);
        $this->app->bind(StartsPayments::class, InvoicePaymentStarter::class);
        $this->app->bind(PaymentReceipts::class, EloquentPaymentReceipts::class);
        $this->app->bind(UnprocessedPayments::class, CallbackUnprocessedPayments::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        Event::listen([OrderCancelled::class, OrderExpired::class], ExpireOpenInvoices::class);
        Event::listen(OrderPersonalDataErased::class, ErasePaymentPersonalData::class);

        if ($this->app->runningInConsole()) {
            $this->commands([RetryCallbacks::class, PruneRejectedCallbacks::class]);

            $this->app->booted(function (): void {
                $schedule = $this->app->make(Schedule::class);
                $schedule->command('payments:retry-callbacks')->everyFiveMinutes()->withoutOverlapping();
                $schedule->command('payments:prune-callbacks')->daily();
            });
        }

        RateLimiter::for('xendit-callback', fn (Request $request) => Limit::perMinute(120)->by((string) $request->ip()));

        RateLimiter::for('payments', fn (Request $request) => Limit::perMinute(10)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));
    }
}
