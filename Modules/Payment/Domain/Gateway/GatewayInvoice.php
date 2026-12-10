<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Gateway;

use DateTimeImmutable;

final readonly class GatewayInvoice
{
    /**
     * @param  array<string, mixed>  $raw  respons asli untuk payments.raw_response
     */
    public function __construct(
        public string $id,
        public string $url,
        public string $status,
        public int $amount,
        public DateTimeImmutable $expiresAt,
        public array $raw,
        public ?int $paidAmount = null,
        /** Mis. BANK_TRANSFER:BCA */
        public ?string $method = null,
    ) {}

    public function isPaid(): bool
    {
        return in_array($this->status, ['PAID', 'SETTLED'], true);
    }
}
