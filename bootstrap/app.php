<?php

use App\Http\ErrorPage;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RejectMalformedText;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Modules\Customer\Http\Middleware\EndSessionsAfterPasswordChange;
use Modules\Customer\Http\Middleware\HoldAccountPendingDeletion;
use Modules\Identity\Http\Middleware\EndStaleAdminSession;
use Modules\Identity\Http\Middleware\EnsureAdminTwoFactorIsConfirmed;
use Modules\Identity\Http\Middleware\RequireAdminPermission;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global dan paling luar, supaya halaman error juga membawa header keamanan.
        $middleware->prepend([SecurityHeaders::class, RejectMalformedText::class]);
        $middleware->web(append: [
            HandleInertiaRequests::class,
            EndSessionsAfterPasswordChange::class,
            HoldAccountPendingDeletion::class,
            EndStaleAdminSession::class,
        ]);

        // Admin dan pembeli punya halaman login sendiri; route login bernama "login" milik Fortify (admin).
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('login') : route('customer.login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*') ? '/admin' : route('customer.account'));

        $middleware->alias([
            'admin.2fa' => EnsureAdminTwoFactorIsConfirmed::class,
            'admin.permission' => RequireAdminPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(fn (Response $response, Throwable $e, Request $request): Response => app(ErrorPage::class)->render($response, $request));
    })->create();
