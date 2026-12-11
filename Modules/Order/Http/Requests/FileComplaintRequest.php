<?php

declare(strict_types=1);

namespace Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Order\Domain\Enums\ComplaintCategory;

final class FileComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(ComplaintCategory::class)],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category.required' => 'Pilih jenis masalahnya.',
            'category.enum' => 'Pilih jenis masalah dari daftar.',
            'description.required' => 'Ceritakan masalahnya.',
            'description.min' => 'Ceritakan masalahnya lebih lengkap (minimal 10 karakter).',
            'description.max' => 'Cerita maksimal 1000 karakter.',
        ];
    }

    public function category(): ComplaintCategory
    {
        return ComplaintCategory::from((string) $this->validated('category'));
    }

    public function description(): string
    {
        return trim((string) $this->validated('description'));
    }
}
