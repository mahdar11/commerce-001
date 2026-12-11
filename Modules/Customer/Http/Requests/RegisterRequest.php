<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class RegisterRequest extends FormRequest
{
    public const PHONE_PATTERN = '/^(\+62|62|0)8[1-9][0-9]{6,11}$/';

    public const PHONE_MESSAGE = 'Nomor HP tidak valid, mis. 081234567890.';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            // citext membuat unique ini tidak membedakan huruf besar/kecil.
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('customers', 'email')],
            'phone' => ['nullable', 'string', 'regex:'.self::PHONE_PATTERN],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'phone.regex' => self::PHONE_MESSAGE,
        ];
    }

    /**
     * Hanya field ini yang dipakai; field lain dari klien (mis. grup harga) diabaikan.
     *
     * @return array{name: string, email: string, phone: string|null, password: string}
     */
    public function profile(): array
    {
        return [
            'name' => (string) $this->input('name'),
            'email' => (string) $this->input('email'),
            'phone' => $this->filled('phone') ? (string) $this->input('phone') : null,
            'password' => (string) $this->input('password'),
        ];
    }
}
