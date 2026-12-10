<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use DateTimeImmutable;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Data order yang dibutuhkan untuk menagih pembayaran. */
final readonly class PayableOrder
{
    /**
     * @param  list<PayableLine>  $lines
     */
    public function __construct(
        public int $id,
        public string $ulid,
        public string $number,
        public int $customerId,
        public bool $awaitingPayment,
        public Money $grandTotal,
        public Money $shippingCost,
        public Money $discountTotal,
        public DateTimeImmutable $paymentExpiresAt,
        public array $lines,
    ) {}
}
