<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Http\Requests\RegisterRequest;
use Modules\Customer\Infrastructure\Google\GoogleSignIn;
use Modules\Customer\Infrastructure\Models\Customer;

final class RegisterController
{
    public function create(GoogleSignIn $google): Response
    {
        return Inertia::render('Customer/Auth/Register', ['google_login' => $google->enabled()]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        // Grup diisi model (retail), bukan dari request.
        $customer = Customer::create($request->profile());

        event(new Registered($customer));
        Auth::guard('web')->login($customer);
        $request->session()->regenerate();

        return redirect()->intended(route('customer.account'));
    }
}
