<?php

declare(strict_types=1);

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cetak label massal: paling banyak 50 pesanan per PDF agar render tetap beberapa detik saja. */
final class PrintLabelsRequest extends FormRequest
{
    public const MAX_ORDERS = 50;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $orders = $this->input('orders');
        if (is_array($orders)) {
            $this->merge(['orders' => array_map(fn (mixed $ulid) => is_string($ulid) ? strtolower(trim($ulid)) : $ulid, $orders)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'orders' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_ORDERS],
            'orders.*' => ['bail', 'string', 'ulid', 'distinct', Rule::exists('orders', 'ulid')->whereNull('archived_at')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'orders.required' => 'Pilih minimal satu pesanan.',
            'orders.max' => 'Maksimal '.self::MAX_ORDERS.' label sekali cetak.',
            'orders.*' => 'Ada pesanan yang tidak dikenal. Muat ulang halaman lalu pilih lagi.',
        ];
    }

    /** @return list<string> */
    public function ulids(): array
    {
        /** @var list<string> */
        return array_values((array) $this->validated('orders'));
    }
}
