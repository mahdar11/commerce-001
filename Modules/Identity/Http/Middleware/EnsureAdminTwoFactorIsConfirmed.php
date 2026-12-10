<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel admin wajib 2FA (TOTP). Admin yang belum mengonfirmasi 2FA diarahkan ke halaman setup.
 */
final class EnsureAdminTwoFactorIsConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if ($admin instanceof AdminUser && $admin->two_factor_confirmed_at === null) {
            return redirect()->route('admin.two-factor.setup');
        }

        return $next($request);
    }
}
