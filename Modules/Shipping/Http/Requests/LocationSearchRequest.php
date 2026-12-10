<?php

declare(strict_types=1);

namespace Modules\Shipping\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LocationSearchRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['q' => ['required', 'string', 'min:3', 'max:100']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['q.min' => 'Ketik minimal 3 huruf.'];
    }
}
