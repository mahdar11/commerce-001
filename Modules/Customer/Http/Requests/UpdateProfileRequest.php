<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Email tidak bisa diubah di sini: perubahan email perlu verifikasi alamat baru. */
final class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:'.RegisterRequest::PHONE_PATTERN],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['phone.regex' => RegisterRequest::PHONE_MESSAGE];
    }

    /** @return array{name: string, phone: string|null} */
    public function profile(): array
    {
        return [
            'name' => (string) $this->input('name'),
            'phone' => $this->filled('phone') ? (string) $this->input('phone') : null,
        ];
    }
}
