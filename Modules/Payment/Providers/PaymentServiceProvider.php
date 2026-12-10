<?php

declare(strict_types=1);

namespace Modules\Payment\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Payment\Domain\Contracts\StartsPayments;
use Modules\Payment\Domain\Gateway\PaymentGateway;
use Modules\Payment\Infrastructure\Services\InvoicePaymentStarter;
use Modules\Payment\Infrastructure\Xendit\XenditInvoiceGateway;

final class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, XenditInvoiceGateway::class);
        $this->app->bind(StartsPayments::class, InvoicePaymentStarter::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        RateLimiter::for('payments', fn (Request $request) => Limit::perMinute(10)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));
    }
}
