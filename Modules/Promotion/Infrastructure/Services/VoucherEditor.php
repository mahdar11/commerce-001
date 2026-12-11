<?php

declare(strict_types=1);

namespace Modules\Promotion\Infrastructure\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Audit\Domain\Contracts\AuditTrail;
use Modules\Promotion\Domain\Enums\VoucherType;
use Modules\Promotion\Domain\Exceptions\QuotaBelowUsage;
use Modules\Promotion\Infrastructure\Models\Voucher;

/**
 * Tambah, ubah, dan hapus voucher (FR-14). Perubahan hanya berlaku untuk order berikutnya; order
 * lama menyimpan potongannya sendiri.
 *
 * @phpstan-type VoucherData array{code: string, type: VoucherType, value: int, max_discount: int|null, min_subtotal: int, quota: int|null, per_customer_limit: int|null, for_resellers: bool, starts_at: Carbon|null, ends_at: Carbon|null, is_active: bool}
 */
final class VoucherEditor
{
    public function __construct(private readonly AuditTrail $audit) {}

    /**
     * @param  VoucherData  $data
     * @param  list<int>  $categoryIds
     */
    public function create(array $data, array $categoryIds): Voucher
    {
        return DB::transaction(function () use ($data, $categoryIds): Voucher {
            $voucher = Voucher::create($data);
            $voucher->syncCategories($categoryIds);

            return $voucher;
        });
    }

    /**
     * @param  VoucherData  $data
     * @param  list<int>  $categoryIds
     *
     * @throws QuotaBelowUsage
     */
    public function update(Voucher $voucher, array $data, array $categoryIds): void
    {
        DB::transaction(function () use ($voucher, $data, $categoryIds): void {
            // Dikunci agar tidak ada checkout yang menambah pemakaian saat kuota diturunkan.
            $current = Voucher::query()->whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($data['quota'] !== null && $data['quota'] < $current->used_count) {
                throw QuotaBelowUsage::used($current->used_count);
            }

            $before = $this->snapshot($current);
            $current->update($data);
            $current->syncCategories($categoryIds);

            $this->audit->change('voucher', $current->id, $current->code, $this->pairs($before, $this->snapshot($current)));
        });
        $voucher->refresh();
    }

    public function delete(Voucher $voucher): void
    {
        DB::transaction(function () use ($voucher): void {
            // Agar kategorinya tidak tertahan oleh voucher yang sudah tidak ada.
            $voucher->syncCategories([]);
            $voucher->delete();
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Voucher $voucher): array
    {
        return [
            'code' => $voucher->code,
            'type' => $voucher->type->value,
            'value' => $voucher->value,
            'max_discount' => $voucher->max_discount,
            'min_subtotal' => $voucher->min_subtotal,
            'quota' => $voucher->quota,
            'per_customer_limit' => $voucher->per_customer_limit,
            'for_resellers' => $voucher->for_resellers,
            'starts_at' => $voucher->starts_at?->toIso8601String(),
            'ends_at' => $voucher->ends_at?->toIso8601String(),
            'is_active' => $voucher->is_active,
            'categories' => $voucher->categoryIds(),
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    private function pairs(array $before, array $after): array
    {
        $pairs = [];
        foreach ($before as $field => $value) {
            $pairs[$field] = [$value, $after[$field]];
        }

        return $pairs;
    }
}
