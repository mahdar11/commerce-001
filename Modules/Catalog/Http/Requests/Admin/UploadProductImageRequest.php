<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Modules\Catalog\Infrastructure\Models\Product;

/**
 * Upload foto produk. Di sini hanya batas awal; jenis dan isi file diperiksa ProductImageUploader (T11).
 * Akses dijaga middleware admin.permission:catalog.manage di route.
 */
final class UploadProductImageRequest extends FormRequest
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
            'image' => ['required', 'file', 'max:'.(int) config('catalog.images.max_kilobytes')],
            'alt' => ['nullable', 'string', 'max:160'],
            'variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $this->product()->id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.max' => 'Ukuran foto melebihi :max KB.',
            'variant_id.exists' => 'Varian tidak ditemukan di produk ini.',
        ];
    }

    public function image(): UploadedFile
    {
        $file = $this->file('image');

        return $file instanceof UploadedFile ? $file : throw new \LogicException('Foto sudah divalidasi.');
    }

    public function variantId(): ?int
    {
        return $this->filled('variant_id') ? (int) $this->input('variant_id') : null;
    }

    public function product(): Product
    {
        $product = $this->route('product');

        return $product instanceof Product ? $product : throw new \LogicException('Route tanpa produk.');
    }
}
