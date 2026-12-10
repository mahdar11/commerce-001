<?php

declare(strict_types=1);

namespace Modules\Inventory\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class ReceiveStockRequest extends FormRequest
{
    public const MAX_QTY = 100_000;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'qty' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QTY],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['qty' => 'jumlah', 'note' => 'catatan'];
    }

    public function qty(): int
    {
        return $this->integer('qty');
    }

    public function note(): string
    {
        return trim((string) $this->string('note')) ?: 'Barang masuk';
    }
}
