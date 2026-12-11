<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Identity\Infrastructure\Services\AdminPasswordLinks;
use Modules\SharedKernel\Http\TextInput;

/** Staf membuat kata sandinya sendiri lewat link email; Super Admin tidak pernah mengetahuinya. */
final class SetAdminPasswordController
{
    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Identity/Auth/SetPassword', [
            'token' => $token,
            'email' => TextInput::trimmed($request->query('email')),
        ]);
    }

    public function update(Request $request, AdminPasswordLinks $links): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', 'max:72', Password::min(12)->letters()->numbers()],
        ], [
            'password.required' => 'Isi kata sandi.',
            'password.confirmed' => 'Kedua kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal 12 karakter.',
            'password.max' => 'Kata sandi paling panjang 72 karakter.',
            'password.letters' => 'Kata sandi harus berisi huruf.',
            'password.numbers' => 'Kata sandi harus berisi angka.',
        ]);

        // Satu jawaban untuk semua sebab, agar halaman ini tidak bisa dipakai menebak email admin.
        if (! $links->setPassword($data['email'], $data['token'], $data['password'])) {
            throw ValidationException::withMessages(['email' => 'Link ini tidak valid atau sudah kedaluwarsa. Minta link baru ke Super Admin.']);
        }

        return to_route('login')->with('flash.success', 'Kata sandi disimpan. Silakan masuk.');
    }
}
