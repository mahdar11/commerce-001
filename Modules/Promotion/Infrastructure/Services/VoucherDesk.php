<?php

declare(strict_types=1);

namespace Modules\Promotion\Infrastructure\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Contracts\CategoryDirectory;
use Modules\Customer\Domain\Contracts\PriceGroups;
use Modules\Promotion\Domain\Contracts\Exceptions\VoucherRejected;
use Modules\Promotion\Domain\Contracts\ReleasesOrderVouchers;
use Modules\Promotion\Domain\Contracts\VoucherDiscount;
use Modules\Promotion\Domain\Contracts\VoucherLine;
use Modules\Promotion\Domain\Contracts\Vouchers;
use Modules\Promotion\Infrastructure\Models\Voucher;
use Modules\Promotion\Infrastructure\Models\VoucherRedemption;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Memeriksa, memakai, dan mengembalikan voucher (FR-14, T5). */
final class VoucherDesk implements ReleasesOrderVouchers, Vouchers
{
    public function __construct(
        private readonly CategoryDirectory $categories,
        private readonly PriceGroups $groups,
    ) {}

    public function discountFor(string $code, int $customerId, array $lines): VoucherDiscount
    {
        $voucher = Voucher::query()->where('code', trim($code))->where('is_active', true)->first()
            ?? throw VoucherRejected::notFound();

        if ($voucher->starts_at?->isFuture()) {
            throw VoucherRejected::notStarted();
        }

        if ($voucher->ends_at !== null && $voucher->ends_at->lessThanOrEqualTo(Carbon::now())) {
            throw VoucherRejected::ended();
        }

        // FSD §12: voucher retail tidak berlaku untuk reseller kecuali ditandai.
        if (! $voucher->for_resellers && ! $this->groups->forCustomer($customerId)->isDefault) {
            throw VoucherRejected::notForResellers();
        }

        if ($voucher->quota !== null && $voucher->used_count >= $voucher->quota) {
            throw VoucherRejected::quotaExhausted();
        }

        if ($voucher->per_customer_limit !== null && $this->usesBy($customerId, $voucher->id) >= $voucher->per_customer_limit) {
            throw VoucherRejected::customerLimitReached();
        }

        return new VoucherDiscount($voucher->id, $voucher->code, $this->discount($voucher, $lines));
    }

    public function redeem(VoucherDiscount $discount, int $customerId, int $orderId): void
    {
        DB::transaction(function () use ($discount, $customerId, $orderId): void {
            // UPDATE ini juga mengunci baris voucher: checkout lain dengan voucher yang sama menunggu
            // di sini, sehingga hitungan per pembeli di bawah tidak bisa didahului.
            $taken = Voucher::query()
                ->whereKey($discount->voucherId)
                ->where('is_active', true)
                ->where(fn (Builder $q) => $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota'))
                ->increment('used_count');

            if ($taken === 0) {
                throw VoucherRejected::quotaExhausted();
            }

            $limit = Voucher::query()->whereKey($discount->voucherId)->value('per_customer_limit');

            if ($limit !== null && $this->usesBy($customerId, $discount->voucherId) >= (int) $limit) {
                throw VoucherRejected::customerLimitReached();
            }

            VoucherRedemption::create([
                'voucher_id' => $discount->voucherId,
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'discount_amount' => $discount->amount->amount,
                'status' => VoucherRedemption::USED,
            ]);
        });
    }

    public function releaseForOrder(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $voucherId = VoucherRedemption::query()->where('order_id', $orderId)->value('voucher_id');
            $released = VoucherRedemption::query()
                ->where('order_id', $orderId)
                ->where('status', VoucherRedemption::USED)
                ->update(['status' => VoucherRedemption::RELEASED]);

            if ($released === 1) {
                // Voucher yang sudah dihapus pun tetap dihitung benar.
                Voucher::withTrashed()->whereKey($voucherId)->decrement('used_count');
            }
        });
    }

    private function usesBy(int $customerId, int $voucherId): int
    {
        return VoucherRedemption::query()
            ->where('voucher_id', $voucherId)
            ->where('customer_id', $customerId)
            ->where('status', VoucherRedemption::USED)
            ->count();
    }

    /** @param list<VoucherLine> $lines */
    private function discount(Voucher $voucher, array $lines): Money
    {
        $categoryIds = $voucher->categoryIds();
        $subtotal = array_reduce(
            $this->eligible($lines, $categoryIds),
            fn (Money $sum, VoucherLine $line) => $sum->add($line->lineTotal),
            Money::of(0),
        );

        if ($subtotal->amount < $voucher->min_subtotal && $subtotal->amount > 0) {
            throw VoucherRejected::belowMinimum(Money::of($voucher->min_subtotal), $categoryIds !== []);
        }

        $discount = $voucher->terms()->discount($subtotal);

        // Tidak ada barang yang didukung, atau persennya terlalu kecil untuk satu rupiah pun.
        return $discount->amount > 0 ? $discount : throw VoucherRejected::noEligibleItems();
    }

    /**
     * @param  list<VoucherLine>  $lines
     * @param  list<int>  $categoryIds
     * @return list<VoucherLine>
     */
    private function eligible(array $lines, array $categoryIds): array
    {
        if ($categoryIds === []) {
            return $lines;
        }

        $paths = $this->categories->ofVariants(array_map(fn (VoucherLine $line) => $line->variantId, $lines));

        return array_values(array_filter(
            $lines,
            fn (VoucherLine $line) => array_intersect($paths[$line->variantId] ?? [], $categoryIds) !== [],
        ));
    }
}
