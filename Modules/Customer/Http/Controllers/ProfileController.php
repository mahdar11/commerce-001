<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Http\Requests\ChangePasswordRequest;
use Modules\Customer\Http\Requests\UpdateProfileRequest;
use Modules\Customer\Infrastructure\Models\Customer;

/** Profil dan kata sandi pembeli (FR-03). */
final class ProfileController
{
    public function edit(Request $request): Response
    {
        $customer = $this->customer($request);

        return Inertia::render('Customer/Account/Profile', [
            'profile' => ['name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->customer($request)->update($request->profile());

        return to_route('customer.account')->with('flash.success', 'Profil disimpan.');
    }

    /** Sesi di perangkat lain diakhiri oleh EndSessionsAfterPasswordChange. */
    public function updatePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $customer = $this->customer($request);
        // remember_token diganti agar "ingat saya" di perangkat lain ikut berakhir.
        $customer->forceFill(['password' => $request->newPassword(), 'remember_token' => Str::random(60)])->save();
        Password::broker('users')->deleteToken($customer);
        $request->session()->regenerate();

        return to_route('customer.account')->with('flash.success', 'Kata sandi diperbarui. Perangkat lain harus masuk lagi.');
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user('web');
        abort_unless($customer instanceof Customer, 403);

        return $customer;
    }
}
