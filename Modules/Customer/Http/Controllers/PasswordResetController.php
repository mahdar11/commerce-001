<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\SharedKernel\Http\TextInput;

final class PasswordResetController
{
    private const SENT = 'Jika email terdaftar, link atur ulang kata sandi sudah dikirim.';

    public function create(): Response
    {
        return Inertia::render('Customer/Auth/ForgotPassword');
    }

    /**
     * Jawaban selalu sama, apa pun hasilnya (terkirim, email tidak ada, atau diminta lagi terlalu
     * cepat), agar halaman ini tidak bisa dipakai menebak email terdaftar.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email']]);

        Password::broker('users')->sendResetLink(['email' => (string) $request->input('email')]);

        return back()->with('flash.success', self::SENT);
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Customer/Auth/ResetPassword', [
            'token' => $token,
            'email' => TextInput::trimmed($request->query('email')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::broker('users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Customer $customer, string $password): void {
                // remember_token diganti agar sesi "ingat saya" di perangkat lain ikut berakhir.
                $customer->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($customer));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Link atur ulang tidak valid atau sudah kedaluwarsa. Minta link baru.']);
        }

        return to_route('customer.login')->with('flash.success', 'Kata sandi diperbarui. Silakan masuk.');
    }
}
