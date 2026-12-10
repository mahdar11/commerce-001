<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Alasan menolak atau mencabut; dikirim ke pembeli lewat email.
 * Akses dijaga middleware admin.permission:resellers.approve di route.
 */
final class ReviewNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['note' => ['required', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.required' => 'Tulis alasannya; pembeli akan membacanya di email.'];
    }
}
