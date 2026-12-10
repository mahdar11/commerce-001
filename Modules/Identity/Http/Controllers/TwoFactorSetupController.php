<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Modules\Identity\Infrastructure\Models\AdminUser;

final class TwoFactorSetupController
{
    public function __invoke(Request $request, EnableTwoFactorAuthentication $enable): Response|RedirectResponse
    {
        $admin = $request->user('admin');
        if (! $admin instanceof AdminUser) {
            abort(401);
        }

        if ($admin->two_factor_confirmed_at !== null) {
            return redirect()->route('admin.dashboard');
        }

        // Idempotent: jika secret sudah ada (setup belum dikonfirmasi), secret yang sama dipakai.
        $enable($admin);
        $admin->refresh();

        return Inertia::render('Identity/Auth/TwoFactorSetup', [
            'qrCodeSvg' => $admin->twoFactorQrCodeSvg(),
            'setupKey' => decrypt((string) $admin->two_factor_secret),
        ]);
    }
}
