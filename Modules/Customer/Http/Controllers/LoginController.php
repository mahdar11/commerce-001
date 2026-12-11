<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Http\Requests\LoginRequest;
use Modules\Customer\Infrastructure\Google\GoogleSignIn;

final class LoginController
{
    public function create(GoogleSignIn $google): Response
    {
        return Inertia::render('Customer/Auth/Login', ['google_login' => $google->enabled()]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = ['email' => (string) $request->input('email'), 'password' => (string) $request->input('password')];

        // Pelanggan yang dihapus lunak tidak ditemukan provider (scope SoftDeletes).
        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            // Pesan sama untuk email salah dan kata sandi salah: tidak membocorkan email terdaftar.
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('customer.account'));
    }

    /**
     * Hanya guard web yang keluar: sesi admin di peramban yang sama tetap utuh.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
