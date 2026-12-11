<?php

declare(strict_types=1);

namespace Modules\Checkout\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Modules\Checkout\Console\PruneIdempotencyKeys;
use Modules\Checkout\Domain\Exceptions\CheckoutRejected;

final class CheckoutServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));

        RateLimiter::for('voucher', fn (Request $request) => Limit::perMinute(20)->by(
            (string) ($request->user('web')?->getAuthIdentifier() ?? $request->ip()),
        ));

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                // Format error API FSD §1: message + code + errors.
                $handler->renderable(function (CheckoutRejected $e, Request $request) {
                    if (! $request->expectsJson()) {
                        throw ValidationException::withMessages([$e->field => $e->getMessage()]);
                    }

                    return response()->json([
                        'message' => $e->getMessage(),
                        'code' => $e->errorCode,
                        'errors' => [$e->field => [$e->getMessage()]],
                    ], $e->status);
                });
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([PruneIdempotencyKeys::class]);

            $this->app->booted(function (): void {
                $this->app->make(Schedule::class)->command('checkout:prune-idempotency-keys')->daily();
            });
        }
    }
}
