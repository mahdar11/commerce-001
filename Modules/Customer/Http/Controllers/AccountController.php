<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Infrastructure\Models\Customer;

final class AccountController
{
    public function show(Request $request): Response
    {
        $customer = $request->user('web');
        abort_unless($customer instanceof Customer, 403);

        return Inertia::render('Customer/Account/Show', [
            'customer' => [
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'group' => $customer->group()->value,
                'email_verified' => $customer->hasVerifiedEmail(),
            ],
        ]);
    }
}
