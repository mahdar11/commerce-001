<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Cms\Infrastructure\Models\Page;
use Modules\SharedKernel\Http\TextInput;

/** Form halaman CMS. Akses dijaga middleware admin.permission:cms.manage di route. */
final class PageRequest extends FormRequest
{
    public const SLUG = '[a-z0-9]+(?:-[a-z0-9]+)*';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $title = TextInput::trimmed($this->input('title'));
        $slug = TextInput::trimmed($this->input('slug'));
        $optional = fn (string $key): ?string => TextInput::trimmed($this->input($key)) === '' ? null : TextInput::trimmed($this->input($key));

        $this->merge([
            'title' => $title,
            'slug' => $slug !== '' ? $slug : Str::slug($title),
            'meta_title' => $optional('meta_title'),
            'meta_description' => $optional('meta_description'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^'.self::SLUG.'$/', Rule::unique('pages', 'slug')->ignore($this->page()?->id)],
            'body' => ['required', 'string', 'max:50000'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $page = $this->page();
            if ($page !== null && $page->isRequired() && $this->input('slug') !== $page->slug) {
                $validator->errors()->add('slug', 'Slug halaman wajib tidak bisa diubah; tautannya dipakai di form daftar dan Google.');
            }

            $placeholders = Page::placeholdersIn(TextInput::trimmed($this->input('body')));
            if ($this->boolean('is_published') && $placeholders > 0) {
                $validator->errors()->add('body', "Masih ada {$placeholders} bagian bertanda [ISI: …]. Lengkapi dulu sebelum menayangkan.");
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung.', 'slug.unique' => 'Slug sudah dipakai halaman lain.'];
    }

    /** @return array{slug: string, title: string, body: string, meta_title: string|null, meta_description: string|null, is_published: bool} */
    public function pageData(): array
    {
        $meta = fn (string $key): ?string => is_string($this->input($key)) ? (string) $this->input($key) : null;

        return [
            'slug' => (string) $this->input('slug'),
            'title' => (string) $this->input('title'),
            'body' => (string) $this->input('body'),
            'meta_title' => $meta('meta_title'),
            'meta_description' => $meta('meta_description'),
            'is_published' => $this->boolean('is_published'),
        ];
    }

    private function page(): ?Page
    {
        $page = $this->route('page');

        return $page instanceof Page ? $page : null;
    }
}
