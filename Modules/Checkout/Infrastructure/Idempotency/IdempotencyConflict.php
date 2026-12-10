<?php

declare(strict_types=1);

namespace Modules\Checkout\Infrastructure\Idempotency;

use RuntimeException;

/** Kunci dipakai ulang untuk request lain, atau request pertama masih berjalan (FSD §1 → 409). */
final class IdempotencyConflict extends RuntimeException
{
    private function __construct(string $message, public readonly string $errorCode)
    {
        parent::__construct($message);
    }

    public static function reused(): self
    {
        return new self('Idempotency-Key ini sudah dipakai untuk pesanan lain.', 'IDEMPOTENCY_KEY_REUSED');
    }

    public static function inProgress(): self
    {
        return new self('Pesanan Anda sedang diproses. Tunggu sebentar.', 'IDEMPOTENCY_IN_PROGRESS');
    }
}
