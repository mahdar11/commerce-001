<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Generator varian ikut menetapkan harga awal, jadi butuh izin ubah harga (FSD §8),
 * selain catalog.manage yang dijaga di route.
 */
final class GenerateVariantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return $admin instanceof Authorizable && $admin->can('catalog.price');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'attribute_value_ids' => ['required', 'array', 'min:1', 'max:200'],
            'attribute_value_ids.*' => ['integer', 'distinct', Rule::exists('attribute_values', 'id')],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'weight_g' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attribute_value_ids.required' => 'Pilih minimal satu ukuran, warna, atau atribut lain.',
            'attribute_value_ids.min' => 'Pilih minimal satu ukuran, warna, atau atribut lain.',
            'attribute_value_ids.*.exists' => 'Nilai atribut tidak dikenal.',
        ];
    }

    /**
     * @return list<int>
     */
    public function attributeValueIds(): array
    {
        return array_values(array_map(intval(...), (array) $this->input('attribute_value_ids')));
    }

    public function price(): Money
    {
        return Money::of((int) $this->input('price'));
    }

    public function weightG(): int
    {
        return (int) $this->input('weight_g');
    }
}
