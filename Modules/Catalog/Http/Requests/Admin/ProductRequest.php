<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Catalog\Application\Data\ProductData;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\Tag;
use Modules\SharedKernel\Http\TextInput;

/**
 * Validasi form produk admin, dipakai untuk tambah dan ubah.
 * Akses sudah dijaga middleware admin.permission:catalog.manage di route.
 */
final class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = TextInput::trimmed($this->input('name'));
        $slug = TextInput::trimmed($this->input('slug'));

        $this->merge([
            'name' => $name,
            'code' => TextInput::trimmed($this->input('code')),
            // Slug kosong diturunkan dari nama.
            'slug' => $slug !== '' ? $slug : Str::slug($name),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->product();

        return [
            'name' => ['required', 'string', 'max:200'],
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9]+(-[A-Z0-9]+)*$/', Rule::unique('products', 'code')->ignore($product?->id)],
            'slug' => ['required', 'string', 'max:220', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($product?->id)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'size_chart_id' => ['nullable', 'integer', Rule::exists('size_charts', 'id')],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'tag_ids' => ['sometimes', 'array', 'max:'.Tag::PER_PRODUCT, $this->knownTags()],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $product = $this->product();

            if ($product === null) {
                return;
            }

            // Slug produk yang pernah tayang tidak diubah: belum ada redirect 301 dari slug lama (FSD §2).
            if ($product->status !== ProductStatus::Draft->value && $this->input('slug') !== $product->slug) {
                $validator->errors()->add('slug', 'Slug produk yang sudah tayang tidak bisa diubah.');
            }

            // Kode produk adalah awalan setiap SKU; mengubahnya membuat SKU lama tidak cocok.
            $hasVariants = ProductVariant::withTrashed()->where('product_id', $product->id)->exists();
            if ($hasVariants && $this->input('code') !== $product->code) {
                $validator->errors()->add('code', 'Kode produk tidak bisa diubah setelah varian dibuat.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode produk hanya huruf kapital, angka, dan tanda hubung, mis. MKN-0012.',
            'slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            'tag_ids.max' => 'Maksimal :max tag per produk.',
        ];
    }

    public function toData(): ProductData
    {
        $categoryId = $this->input('category_id');
        $sizeChartId = $this->input('size_chart_id');
        $brandId = $this->input('brand_id');

        return new ProductData(
            name: (string) $this->input('name'),
            code: (string) $this->input('code'),
            slug: (string) $this->input('slug'),
            categoryId: $categoryId === null || $categoryId === '' ? null : (int) $categoryId,
            sizeChartId: $sizeChartId === null || $sizeChartId === '' ? null : (int) $sizeChartId,
            brandId: $brandId === null || $brandId === '' ? null : (int) $brandId,
            tagIds: $this->has('tag_ids') ? array_values(array_unique(array_map('intval', (array) $this->input('tag_ids')))) : null,
        );
    }

    /** Setiap id harus bilangan bulat milik tag yang ada; dicek sebelum menyentuh kolom bigint. */
    private function knownTags(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $ids = is_array($value) ? $value : [];
            $integers = array_filter($ids, fn (mixed $id) => is_int($id) || (is_string($id) && ctype_digit($id)));
            $unique = array_unique(array_map('intval', $integers));

            if (count($integers) !== count($ids) || Tag::query()->whereKey($unique)->count() !== count($unique)) {
                $fail('Tag yang dipilih tidak ditemukan. Muat ulang halaman lalu pilih lagi.');
            }
        };
    }

    private function product(): ?Product
    {
        $product = $this->route('product');

        return $product instanceof Product ? $product : null;
    }
}
