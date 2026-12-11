<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class WishlistRequest extends FormRequest
{
    /** Sama dengan aturan slug produk di admin. */
    public const SLUG = '[a-z0-9]+(?:-[a-z0-9]+)*';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['product' => ['required', 'string', 'max:220', 'regex:/^'.self::SLUG.'$/']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['product.*' => 'Produk tidak dikenal.'];
    }

    public function slug(): string
    {
        return $this->string('product')->toString();
    }
}
