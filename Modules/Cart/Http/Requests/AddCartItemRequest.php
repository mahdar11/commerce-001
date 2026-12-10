<?php

declare(strict_types=1);

namespace Modules\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Hanya variant_id dan qty yang dibaca; harga dari klien diabaikan (AC-03).
 * Keberadaan varian dicek lewat VariantDirectory, bukan rule exists ke tabel Catalog.
 */
final class AddCartItemRequest extends FormRequest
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
        return [
            'variant_id' => ['required', 'integer', 'min:1'],
            'qty' => ['required', 'integer', 'min:1', 'max:'.(int) config('cart.max_qty_per_item')],
        ];
    }
}
