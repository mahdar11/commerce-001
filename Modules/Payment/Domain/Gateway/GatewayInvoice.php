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
    ) {}
}
