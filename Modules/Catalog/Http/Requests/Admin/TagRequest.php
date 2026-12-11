<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Catalog\Infrastructure\Models\Tag;
use Modules\SharedKernel\Http\TextInput;

/**
 * Form tag admin (FR-04). Akses dijaga middleware admin.permission:catalog.manage di route.
 */
final class TagRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:40', $this->uniqueName()],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('tags', 'slug')->ignore($this->tag()?->id)],
            'show_badge' => ['nullable', 'boolean'],
            'home_position' => ['nullable', 'integer', 'between:1,99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            'slug.unique' => 'Slug sudah dipakai tag lain.',
            'home_position.between' => 'Urutan rak antara :min dan :max.',
        ];
    }

    /** @return array{name: string, slug: string, show_badge: bool, home_position: int|null} */
    public function tagData(): array
    {
        $position = $this->input('home_position');

        return [
            'name' => (string) $this->input('name'),
            'slug' => (string) $this->input('slug'),
            'show_badge' => $this->boolean('show_badge'),
            'home_position' => $position === null || $position === '' ? null : (int) $position,
        ];
    }

    /** Nama unik tanpa membedakan huruf besar (indeks lower(name)). */
    private function uniqueName(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $taken = Tag::query()
                ->whereRaw('lower(name) = lower(?)', [(string) $value])
                ->when($this->tag() !== null, fn ($q) => $q->whereKeyNot($this->tag()?->id))
                ->exists();

            if ($taken) {
                $fail('Nama tag sudah dipakai.');
            }
        };
    }

    private function tag(): ?Tag
    {
        $tag = $this->route('tag');

        return $tag instanceof Tag ? $tag : null;
    }
}
