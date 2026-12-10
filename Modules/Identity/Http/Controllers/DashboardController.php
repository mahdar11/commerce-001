<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Identity\Infrastructure\Models\AdminUser;

final class DashboardController
{
    public function __invoke(Request $request): Response
    {
        $admin = $request->user('admin');
        if (! $admin instanceof AdminUser) {
            abort(401);
        }

        return Inertia::render('Identity/Dashboard', [
            'admin' => [
                'name' => $admin->name,
                'email' => $admin->email,
                'roles' => $admin->getRoleNames()->values()->all(),
            ],
        ]);
    }
}
