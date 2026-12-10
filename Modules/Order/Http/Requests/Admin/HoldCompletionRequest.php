<?php

declare(strict_types=1);

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class HoldCompletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Tulis isi komplain pembeli.',
            'reason.max' => 'Alasan maksimal 255 karakter.',
        ];
    }

    public function reason(): string
    {
        return trim((string) $this->input('reason'));
    }
}
