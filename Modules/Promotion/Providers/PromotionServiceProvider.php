<?php

declare(strict_types=1);

namespace Modules\Promotion\Providers;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Modules\Promotion\Domain\Contracts\ReleasesOrderVouchers;
use Modules\Promotion\Domain\Contracts\Vouchers;
use Modules\Promotion\Domain\Exceptions\QuotaBelowUsage;
use Modules\Promotion\Infrastructure\Services\VoucherDesk;

/** Voucher (FR-14). */
final class PromotionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Vouchers::class, VoucherDesk::class);
        $this->app->bind(ReleasesOrderVouchers::class, VoucherDesk::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                $handler->renderable(function (QuotaBelowUsage $e, Request $request) {
                    throw ValidationException::withMessages(['quota' => $e->getMessage()]);
                });
            }
        });
    }
}
