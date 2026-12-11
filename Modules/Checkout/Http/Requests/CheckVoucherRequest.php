<?php

declare(strict_types=1);

namespace Modules\Checkout\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CheckVoucherRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['voucher_code' => ['required', 'string', 'max:40']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'voucher_code.required' => 'Isi kode voucher.',
            'voucher_code.max' => 'Kode voucher tidak ditemukan.',
        ];
    }
}
