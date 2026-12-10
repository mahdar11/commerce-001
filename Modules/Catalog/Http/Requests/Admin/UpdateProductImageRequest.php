<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\Infrastructure\Models\ProductImage;

/**
 * Ubah teks alt dan varian sebuah foto. Akses dijaga middleware admin.permission:catalog.manage di route.
 */
final class UpdateProductImageRequest extends FormRequest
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
            // Alt dipakai pembaca layar dan SEO, jadi tidak boleh kosong.
            'alt' => ['required', 'string', 'max:160'],
            'variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $this->image()->product_id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alt.required' => 'Teks alt wajib diisi.',
            'variant_id.exists' => 'Varian tidak ditemukan di produk ini.',
        ];
    }

    public function variantId(): ?int
    {
        return $this->filled('variant_id') ? (int) $this->input('variant_id') : null;
    }

    public function image(): ProductImage
    {
        $image = $this->route('image');

        return $image instanceof ProductImage ? $image : throw new \LogicException('Route tanpa foto.');
    }
}
