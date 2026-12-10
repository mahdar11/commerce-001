<?php

declare(strict_types=1);

namespace Modules\Inventory\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class AdjustStockRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'counted' => ['required', 'integer', 'min:0', 'max:'.ReceiveStockRequest::MAX_QTY],
            'expected_on_hand' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['counted' => 'jumlah hitungan', 'reason' => 'alasan'];
    }

    public function counted(): int
    {
        return $this->integer('counted');
    }

    public function expectedOnHand(): int
    {
        return $this->integer('expected_on_hand');
    }

    public function reason(): string
    {
        return trim((string) $this->string('reason'));
    }
}
