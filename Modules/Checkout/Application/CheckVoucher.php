<?php

declare(strict_types=1);

namespace Modules\Checkout\Application;

use Modules\Checkout\Domain\Exceptions\CheckoutRejected;
use Modules\Promotion\Domain\Contracts\Exceptions\VoucherRejected;
use Modules\Promotion\Domain\Contracts\Vouchers;

/** Potongan voucher untuk keranjang saat ini (FSD §3 langkah 4). Dihitung ulang saat order dibuat. */
final class CheckVoucher
{
    public function __construct(
        private readonly CartPricer $pricer,
        private readonly Vouchers $vouchers,
    ) {}

    /**
     * @return array{code: string, discount_total: int}
     *
     * @throws CheckoutRejected
     */
    public function __invoke(int $customerId, string $code): array
    {
        try {
            $discount = $this->vouchers->discountFor($code, $customerId, $this->pricer->forCustomer($customerId)->voucherLines());
        } catch (VoucherRejected $e) {
            throw CheckoutRejected::voucher($e);
        }

        return ['code' => $discount->code, 'discount_total' => $discount->amount->amount];
    }
}
