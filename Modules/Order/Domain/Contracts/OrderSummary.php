<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use DateTimeImmutable;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Ringkasan order untuk pesan ke pembeli (modul Notification). */
final readonly class OrderSummary
{
    /**
     * @param  list<OrderSummaryLine>  $lines
     */
    public function __construct(
        public int $id,
        public string $ulid,
        public string $number,
        public int $customerId,
        public Money $subtotal,
        public Money $discountTotal,
        public ?string $voucherCode,
        public Money $shippingCost,
        public Money $grandTotal,
        public DateTimeImmutable $paymentExpiresAt,
        public ?string $cancelReason,
        public array $lines,
    ) {}
}
