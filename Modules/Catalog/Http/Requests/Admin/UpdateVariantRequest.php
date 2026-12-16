<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Infrastructure\Models\ProductVariant;

/**
 * Ubah satu varian. Berat dan status cukup catalog.manage (route); harga dan harga coret
 * hanya boleh berubah bila admin punya catalog.price (FSD §8).
 */
final class UpdateVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $variant = $this->variant();
        $admin = $this->user('admin');

        $priceChanged = (int) $this->input('price') !== $variant->price
            || $this->compareAtPrice() !== $variant->compare_at_price;

        return ! $priceChanged || ($admin instanceof Authorizable && $admin->can('catalog.price'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'compare_at_price' => ['nullable', 'integer', 'gt:price', 'max:1000000000'],
            'weight_g' => ['required', 'integer', 'min:1', 'max:100000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $variant = $this->variant();

            if ($this->input('status') !== 'inactive' || $variant->status !== 'active') {
                return;
            }

            // Produk aktif wajib punya ≥ 1 varian aktif (FSD §2).
            $productIsActive = $variant->product()->where('status', ProductStatus::Active->value)->exists();
            $otherActive = ProductVariant::query()
                ->where('product_id', $variant->product_id)
                ->whereKeyNot($variant->id)
                ->where('status', 'active')
                ->exists();

            if ($productIsActive && ! $otherActive) {
                $validator->errors()->add('status', 'Produk aktif harus punya minimal satu varian aktif. Nonaktifkan produknya bila ingin berhenti menjual.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['compare_at_price.gt' => 'Harga coret harus lebih tinggi dari harga jual.'];
    }

    public function compareAtPrice(): ?int
    {
        $value = $this->input('compare_at_price');

        return $value === null || $value === '' ? null : (int) $value;
    }

    private function variant(): ProductVariant
    {
        $variant = $this->route('variant');

        if (! $variant instanceof ProductVariant) {
            abort(404);
        }

        return $variant;
    }
}
