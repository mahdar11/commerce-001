<?php

declare(strict_types=1);

namespace Modules\Promotion\Infrastructure\Queries;

use Illuminate\Support\Carbon;
use Modules\Promotion\Infrastructure\Models\Voucher;

/**
 * Read model voucher untuk panel admin.
 *
 * @phpstan-type VoucherRow array{id: int, code: string, type: string, value: int, max_discount: int|null, min_subtotal: int, quota: int|null, used_count: int, for_resellers: bool, starts_at: string|null, ends_at: string|null, status: string, status_label: string}
 */
final class VoucherQuery
{
    /** @return list<VoucherRow> terbaru dulu */
    public function all(): array
    {
        return array_values(Voucher::query()->orderByDesc('id')->get()->map(fn (Voucher $voucher) => [
            'id' => $voucher->id,
            'code' => $voucher->code,
            'type' => $voucher->type->value,
            'value' => $voucher->value,
            'max_discount' => $voucher->max_discount,
            'min_subtotal' => $voucher->min_subtotal,
            'quota' => $voucher->quota,
            'used_count' => $voucher->used_count,
            'for_resellers' => $voucher->for_resellers,
            'starts_at' => $voucher->starts_at?->toIso8601String(),
            'ends_at' => $voucher->ends_at?->toIso8601String(),
            'status' => $voucher->status()->value,
            'status_label' => $voucher->status()->label(),
        ])->all());
    }

    /** @return array{id: int, code: string, type: string, value: int, max_discount: int|null, min_subtotal: int, quota: int|null, per_customer_limit: int|null, used_count: int, for_resellers: bool, starts_at: string|null, ends_at: string|null, is_active: bool, category_ids: list<int>} */
    public function forEdit(Voucher $voucher): array
    {
        return [
            'id' => $voucher->id,
            'code' => $voucher->code,
            'type' => $voucher->type->value,
            'value' => $voucher->value,
            'max_discount' => $voucher->max_discount,
            'min_subtotal' => $voucher->min_subtotal,
            'quota' => $voucher->quota,
            'per_customer_limit' => $voucher->per_customer_limit,
            'used_count' => $voucher->used_count,
            'for_resellers' => $voucher->for_resellers,
            'starts_at' => $this->local($voucher->starts_at),
            'ends_at' => $this->local($voucher->ends_at),
            'is_active' => $voucher->is_active,
            'category_ids' => $voucher->categoryIds(),
        ];
    }

    /** Nilai untuk input datetime-local, dalam WIB. */
    private function local(?Carbon $time): ?string
    {
        return $time?->copy()->setTimezone(Voucher::TIMEZONE)->format(Voucher::SCHEDULE_FORMAT);
    }
}
