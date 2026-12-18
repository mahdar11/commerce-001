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
    private const SENT = 'Link atur ulang kata sandi sudah dikirim ke email Anda.';

    private const NOT_REGISTERED = 'Email ini belum terdaftar. Periksa kembali atau daftar akun baru.';

    private const TOO_SOON = 'Link baru saja dikirim. Cek email Anda, atau tunggu 1 menit sebelum meminta lagi.';

    public function create(): Response
    {
        return Inertia::render('Customer/Auth/ForgotPassword');
    }

    /**
     * Email yang tidak terdaftar ditolak dengan pesan jelas. Form daftar sudah memberi tahu email
     * terdaftar (risiko diterima di docs/SECURITY-2026-12-12.md), jadi halaman ini tidak menambah
     * kebocoran; percobaannya dibatasi oleh throttle route.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email']]);

        $status = Password::broker('users')->sendResetLink(['email' => (string) $request->input('email')]);

        return match ($status) {
            Password::RESET_LINK_SENT => back()->with('flash.success', self::SENT),
            Password::RESET_THROTTLED => throw ValidationException::withMessages(['email' => self::TOO_SOON]),
            default => throw ValidationException::withMessages(['email' => self::NOT_REGISTERED]),
        };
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
