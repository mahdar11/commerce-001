<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\SharedKernel\Http\TextInput;

/**
 * Tambah atau ubah nilai atribut. Kode (value) hanya dibaca saat menambah; saat mengubah
 * kode diabaikan karena sudah menjadi bagian SKU.
 * Akses dijaga middleware admin.permission:catalog.manage di route.
 */
final class AttributeValueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->isCreating()) {
            $this->merge(['value' => mb_strtoupper(TextInput::trimmed($this->input('value')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $attribute = $this->attributeModel();

        $rules = [
            'label' => ['required', 'string', 'max:64'],
            // Atribut swatch (warna) butuh warna untuk lingkaran pilihan di toko.
            'hex_color' => [$attribute->type === 'swatch' ? 'required' : 'nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];

        if ($this->isCreating()) {
            $rules['value'] = [
                'required', 'string', 'max:16', 'regex:/^[A-Z0-9]+$/',
                Rule::unique('attribute_values', 'value')->where('attribute_id', $attribute->id),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'value.regex' => 'Kode hanya huruf dan angka tanpa spasi atau tanda hubung, mis. HTM atau XL.',
            'value.unique' => 'Kode ini sudah dipakai di atribut yang sama.',
            'hex_color.required' => 'Pilih warnanya.',
            'hex_color.regex' => 'Warna harus berformat #RRGGBB.',
        ];
    }

    public function hexColor(): ?string
    {
        return $this->filled('hex_color') ? (string) $this->input('hex_color') : null;
    }

    public function attributeModel(): Attribute
    {
        $attribute = $this->route('attribute');
        $value = $this->route('attributeValue');

        return match (true) {
            $attribute instanceof Attribute => $attribute,
            $value instanceof AttributeValue => $value->attribute,
            default => throw new \LogicException('Route tanpa atribut.'),
        };
    }

    private function isCreating(): bool
    {
        return $this->route('attribute') instanceof Attribute;
    }
}
