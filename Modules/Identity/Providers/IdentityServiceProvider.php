<?php

declare(strict_types=1);

namespace Modules\Identity\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;
use Modules\Identity\Domain\Contracts\AdminDirectory;
use Modules\Identity\Domain\Exceptions\AdminChangeNotAllowed;
use Modules\Identity\Infrastructure\Listeners\NotifyAdminsOfFailedAwb;
use Modules\Identity\Infrastructure\Listeners\NotifyOrderTeamOfComplaint;
use Modules\Identity\Infrastructure\Listeners\NotifyOrderTeamOfFailedDelivery;
use Modules\Identity\Infrastructure\Listeners\NotifyOrderTeamOfPaymentProblem;
use Modules\Identity\Infrastructure\Listeners\RecordAdminLogin;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Services\EloquentAdminDirectory;
use Modules\Order\Domain\Events\ComplaintFiled;
use Modules\Payment\Domain\Events\PaymentNeedsReview;
use Modules\SharedKernel\Http\TextInput;
use Modules\Shipping\Domain\Events\ShipmentAwbFailed;
use Modules\Shipping\Domain\Events\ShipmentDeliveryFailed;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AdminDirectory::class, EloquentAdminDirectory::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        Event::listen(ShipmentAwbFailed::class, NotifyAdminsOfFailedAwb::class);
        Event::listen(ShipmentDeliveryFailed::class, NotifyOrderTeamOfFailedDelivery::class);
        Event::listen(ComplaintFiled::class, NotifyOrderTeamOfComplaint::class);
        Event::listen(PaymentNeedsReview::class, NotifyOrderTeamOfPaymentProblem::class);

        Event::listen(Login::class, RecordAdminLogin::class);

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                $handler->renderable(function (AdminChangeNotAllowed $e): never {
                    throw ValidationException::withMessages([$e->field => $e->getMessage()]);
                });
            }
        });

        // AC-11: maks 5 percobaan login per menit per email+IP. Batas per IP menahan tebakan ke banyak email.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower(TextInput::trimmed($request->input('email'))).'|'.$request->ip()),
            Limit::perMinute(20)->by('ip|'.$request->ip()),
        ]);

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by(
            (string) $request->session()->get('login.id'),
        ));

        Fortify::loginView(fn () => Inertia::render('Identity/Auth/AdminLogin'));
        Fortify::twoFactorChallengeView(fn () => Inertia::render('Identity/Auth/TwoFactorChallenge'));

        Fortify::authenticateUsing(function (Request $request): ?AdminUser {
            $admin = AdminUser::query()->where('email', $request->input('email'))->first();

            if ($admin === null || ! $admin->is_active) {
                // Sama lamanya dengan memeriksa kata sandi, supaya email admin tidak bisa ditebak dari waktu respons.
                Hash::make('-');

                return null;
            }

            return Hash::check((string) $request->input('password'), $admin->password) ? $admin : null;
        });
    }
}
