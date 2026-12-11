<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Catalog\Application\Data\CategoryData;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\SharedKernel\Http\TextInput;

/**
 * Validasi form kategori admin, dipakai untuk tambah dan ubah. Putaran pohon diperiksa
 * CategoryEditor di bawah kunci, bukan di sini.
 * Akses dijaga middleware admin.permission:catalog.manage di route.
 */
final class CategoryRequest extends FormRequest
{
    public const GENDERS = ['women', 'men', 'kids', 'unisex'];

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
            // Slug kosong diturunkan dari nama.
            'slug' => $slug !== '' ? $slug : Str::slug($name),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($this->category()?->id)],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'gender' => ['required', Rule::in(self::GENDERS)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
            'requires_size_chart' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            'parent_id.exists' => 'Kategori induk tidak ditemukan.',
        ];
    }

    public function toData(): CategoryData
    {
        return new CategoryData(
            name: (string) $this->input('name'),
            slug: (string) $this->input('slug'),
            parentId: $this->filled('parent_id') ? (int) $this->input('parent_id') : null,
            gender: (string) $this->input('gender'),
            sortOrder: (int) $this->input('sort_order'),
            isActive: $this->boolean('is_active'),
            requiresSizeChart: $this->boolean('requires_size_chart'),
        );
    }

    private function category(): ?Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : null;
    }
}
