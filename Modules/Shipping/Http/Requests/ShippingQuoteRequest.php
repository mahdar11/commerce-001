<?php

declare(strict_types=1);

namespace Modules\Shipping\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Hanya address_id yang dibaca; berat, tujuan, dan ongkir dari client diabaikan (AC-03). */
final class ShippingQuoteRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'address_id' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $message = 'Pilih alamat dari buku alamat Anda.';

        return ['address_id.required' => $message, 'address_id.integer' => $message, 'address_id.min' => $message];
    }

    public function customerId(): int
    {
        return (int) $this->user('web')?->getAuthIdentifier();
    }
}
