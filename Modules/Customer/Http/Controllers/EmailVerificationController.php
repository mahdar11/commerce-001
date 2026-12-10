<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Infrastructure\Models\Customer;

final class EmailVerificationController
{
    public function notice(Request $request): Response|RedirectResponse
    {
        return $this->customer($request)->hasVerifiedEmail()
            ? to_route('customer.account')
            : Inertia::render('Customer/Auth/VerifyEmail');
    }

    /**
     * Route ini dijaga auth:web + signed. Link hanya berlaku untuk pembeli yang sedang login
     * dan email yang masih sama dengan saat link dibuat.
     */
    public function verify(Request $request, string $customer, string $hash): RedirectResponse
    {
        $current = $this->customer($request);

        abort_unless(
            hash_equals($current->ulid, $customer) && hash_equals(sha1($current->getEmailForVerification()), $hash),
            403,
        );

        if (! $current->hasVerifiedEmail() && $current->markEmailAsVerified()) {
            event(new Verified($current));
        }

        return to_route('customer.account')->with('flash.success', 'Email berhasil diverifikasi.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $customer = $this->customer($request);

        if ($customer->hasVerifiedEmail()) {
            return to_route('customer.account');
        }

        $customer->sendEmailVerificationNotification();

        return back()->with('flash.success', 'Link verifikasi baru sudah dikirim.');
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user('web');
        abort_unless($customer instanceof Customer, 403);

        return $customer;
    }
}
