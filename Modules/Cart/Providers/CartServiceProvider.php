<?php

declare(strict_types=1);

namespace Modules\Cart\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Modules\Cart\Console\PruneExpiredCarts;
use Modules\Cart\Domain\Contracts\CurrentCart;
use Modules\Cart\Domain\Contracts\CustomerCart;
use Modules\Cart\Domain\Exceptions\CartItemRejected;
use Modules\Cart\Http\RequestCart;
use Modules\Cart\Infrastructure\Listeners\DeleteCartOfDeletedCustomer;
use Modules\Cart\Infrastructure\Listeners\MergeGuestCartOnLogin;
use Modules\Cart\Infrastructure\Services\CustomerCartSummaries;
use Modules\Customer\Domain\Events\CustomerDeleted;

final class CartServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CustomerCart::class, CustomerCartSummaries::class);
        $this->app->bind(CurrentCart::class, RequestCart::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        Event::listen(Login::class, MergeGuestCartOnLogin::class);
        Event::listen(CustomerDeleted::class, DeleteCartOfDeletedCustomer::class);

        // API publik 120/menit per IP (FSD §10); pembeli login dihitung per akun.
        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(120)->by(
            $request->user('web')?->getAuthIdentifier() ?? $request->ip(),
        ));

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                $handler->renderable(function (CartItemRejected $e) {
                    throw ValidationException::withMessages([$e->field => $e->getMessage()]);
                });
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([PruneExpiredCarts::class]);

            $this->app->booted(function (): void {
                $this->app->make(Schedule::class)->command('cart:prune-expired')->weekly();
            });
        }
    }
}
