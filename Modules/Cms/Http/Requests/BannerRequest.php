<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;
use Modules\Cms\Infrastructure\Models\Banner;
use Modules\SharedKernel\Http\TextInput;

/**
 * Form banner admin (FR-16). Isi gambar diperiksa ImageSanitizer (T11); di sini batas awal saja.
 * Akses dijaga middleware admin.permission:cms.manage di route.
 */
final class BannerRequest extends FormRequest
{
    /** Path di toko ini: diawali satu garis miring, tanpa backslash atau spasi (T16, open redirect). */
    private const INTERNAL_PATH = '#^/(?![/\\\\])[^\s\\\\]*$#D';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => TextInput::trimmed($this->input('title')),
            'link_url' => $this->withoutOwnHost(TextInput::trimmed($this->input('link_url'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'link_url' => ['nullable', 'string', 'max:255', 'regex:'.self::INTERNAL_PATH],
            'image' => [$this->route('banner') instanceof Banner ? 'nullable' : 'required', 'file', 'max:'.(int) config('catalog.images.max_kilobytes')],
            'starts_at' => ['nullable', 'date_format:'.Banner::SCHEDULE_FORMAT],
            'ends_at' => ['nullable', 'date_format:'.Banner::SCHEDULE_FORMAT],
            'sort_order' => ['nullable', 'integer', 'between:0,999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                return;
            }

            $start = $this->schedule('starts_at');
            $end = $this->schedule('ends_at');
            if ($start !== null && $end !== null && $end->lessThanOrEqualTo($start)) {
                $validator->errors()->add('ends_at', 'Waktu selesai harus setelah waktu mulai.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => 'Pilih gambar banner.',
            'link_url.regex' => 'Tautan harus ke halaman toko ini, mis. /t/lebaran atau /c/gamis.',
        ];
    }

    /** @return array{title: string, link_url: string|null, starts_at: Carbon|null, ends_at: Carbon|null, sort_order: int, is_active: bool} */
    public function bannerData(): array
    {
        $link = (string) $this->input('link_url');

        return [
            'title' => (string) $this->input('title'),
            'link_url' => $link === '' ? null : $link,
            'starts_at' => $this->schedule('starts_at'),
            'ends_at' => $this->schedule('ends_at'),
            'sort_order' => (int) $this->input('sort_order'),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    public function image(): ?UploadedFile
    {
        $file = $this->file('image');

        return $file instanceof UploadedFile ? $file : null;
    }

    /** Waktu dari form (WIB) sebagai UTC. */
    private function schedule(string $field): ?Carbon
    {
        $value = $this->input($field);
        if (! is_string($value) || $value === '') {
            return null;
        }

        return Carbon::createFromFormat('!'.Banner::SCHEDULE_FORMAT, $value, Banner::TIMEZONE)?->utc();
    }

    /** Tautan lengkap toko ini yang ditempel admin disingkat menjadi path-nya. */
    private function withoutOwnHost(string $link): string
    {
        $home = rtrim((string) config('app.url'), '/');

        if ($home === '' || ($link !== $home && ! str_starts_with($link, $home.'/'))) {
            return $link;
        }

        $path = substr($link, strlen($home));

        return $path === '' ? '/' : $path;
    }
}
