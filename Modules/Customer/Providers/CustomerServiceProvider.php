<?php

declare(strict_types=1);

namespace Modules\Customer\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Customer\Console\DeleteScheduledAccounts;
use Modules\Customer\Domain\Contracts\AccountDeletionBlocker;
use Modules\Customer\Domain\Contracts\CustomerAddresses;
use Modules\Customer\Domain\Contracts\CustomerProfiles;
use Modules\Customer\Domain\Contracts\PriceGroups;
use Modules\Customer\Domain\Contracts\Wishlists;
use Modules\Customer\Domain\Exceptions\AccountCannotBeDeleted;
use Modules\Customer\Domain\Exceptions\AddressLimitReached;
use Modules\Customer\Domain\Exceptions\InvalidResellerApplication;
use Modules\Customer\Infrastructure\Services\AccountDeletion;
use Modules\Customer\Infrastructure\Services\EloquentCustomerAddresses;
use Modules\Customer\Infrastructure\Services\EloquentCustomerProfiles;
use Modules\Customer\Infrastructure\Services\EloquentPriceGroups;
use Modules\Customer\Infrastructure\Services\EloquentWishlists;
use Modules\SharedKernel\Http\TextInput;

final class CustomerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PriceGroups::class, EloquentPriceGroups::class);
        $this->app->bind(CustomerAddresses::class, EloquentCustomerAddresses::class);
        $this->app->bind(CustomerProfiles::class, EloquentCustomerProfiles::class);
        $this->app->bind(Wishlists::class, EloquentWishlists::class);
        $this->app->when(AccountDeletion::class)->needs('$blockers')->giveTagged(AccountDeletionBlocker::TAG);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
        $this->loadRoutesFrom(__DIR__.'/../Http/admin.php');

        if ($this->app->runningInConsole()) {
            $this->commands([DeleteScheduledAccounts::class]);

            $this->app->booted(function (): void {
                $this->app->make(Schedule::class)->command('customers:delete-scheduled')->hourly()->withoutOverlapping();
            });
        }

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                $handler->renderable(function (InvalidResellerApplication $e) {
                    throw ValidationException::withMessages(['application' => $e->getMessage()]);
                });
                $handler->renderable(function (AccountCannotBeDeleted $e) {
                    throw ValidationException::withMessages(['account' => $e->getMessage()]);
                });
                $handler->renderable(function (AddressLimitReached $e) {
                    throw ValidationException::withMessages(['address' => $e->getMessage()]);
                });
            }
        });

        // FSD §10: login 5/menit per email+IP, sama dengan admin (AC-11). Batas per IP menahan tebakan ke
        // banyak email sekaligus; longgar karena pembeli di jaringan seluler berbagi IP.
        RateLimiter::for('customer-login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower(TextInput::trimmed($request->input('email'))).'|'.$request->ip()),
            Limit::perMinute(60)->by('ip|'.$request->ip()),
        ]);

        // Menahan pendaftaran massal dari satu IP.
        RateLimiter::for('customer-google', fn (Request $request) => Limit::perMinute(10)->by((string) $request->ip()));
        RateLimiter::for('customer-register', fn (Request $request) => Limit::perMinute(10)->by((string) $request->ip()));
    }
}
