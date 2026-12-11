<?php

declare(strict_types=1);

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SharedKernel\Http\TextInput;

final class ManualAwbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['awb_number' => strtoupper(TextInput::trimmed($this->input('awb_number')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['awb_number' => ['required', 'string', 'regex:/^[A-Z0-9]{8,32}$/']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'awb_number.required' => 'Nomor resi wajib diisi.',
            'awb_number.regex' => 'Nomor resi hanya huruf dan angka, 8–32 karakter.',
        ];
    }

    public function awbNumber(): string
    {
        return (string) $this->input('awb_number');
    }
}
