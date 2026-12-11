<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Catalog\Infrastructure\Models\Brand;
use Modules\SharedKernel\Http\TextInput;

/**
 * Form brand admin. Isi logo diperiksa ProductImageUploader::safeWebp (T11); di sini batas awal saja.
 * Akses dijaga middleware admin.permission:catalog.manage di route.
 */
final class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = TextInput::trimmed($this->input('name'));
        $slug = TextInput::trimmed($this->input('slug'));

        $this->merge(['name' => $name, 'slug' => $slug !== '' ? $slug : Str::slug($name)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80', $this->uniqueName()],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('brands', 'slug')->ignore($this->brand()?->id)],
            'logo' => ['nullable', 'file', 'max:'.(int) config('catalog.images.max_kilobytes')],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            'slug.unique' => 'Slug sudah dipakai brand lain.',
        ];
    }

    public function name(): string
    {
        return (string) $this->input('name');
    }

    public function slug(): string
    {
        return (string) $this->input('slug');
    }

    public function logo(): ?UploadedFile
    {
        $file = $this->file('logo');

        return $file instanceof UploadedFile ? $file : null;
    }

    public function removeLogo(): bool
    {
        return $this->boolean('remove_logo');
    }

    /** Nama unik tanpa membedakan huruf besar (indeks lower(name)). */
    private function uniqueName(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $taken = Brand::query()
                ->whereRaw('lower(name) = lower(?)', [(string) $value])
                ->when($this->brand() !== null, fn ($q) => $q->whereKeyNot($this->brand()?->id))
                ->exists();

            if ($taken) {
                $fail('Nama brand sudah dipakai.');
            }
        };
    }

    private function brand(): ?Brand
    {
        $brand = $this->route('brand');

        return $brand instanceof Brand ? $brand : null;
    }
}
