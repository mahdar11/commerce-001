<?php

declare(strict_types=1);

namespace Modules\Cart\Domain\ValueObjects;

use InvalidArgumentException;

/**
 * Pemilik keranjang: pembeli yang login, atau tamu dengan token cookie (FSD §3).
 * Token tamu boleh null sebelum keranjang pertama dibuat.
 */
final readonly class CartOwner
{
    private function __construct(
        public ?int $customerId,
        public ?string $guestToken,
    ) {}

    public static function customer(int $customerId): self
    {
        return new self($customerId, null);
    }

    public static function guest(?string $token): self
    {
        if ($token !== null && $token === '') {
            throw new InvalidArgumentException('Token tamu tidak boleh kosong.');
        }

        return new self(null, $token);
    }

    public function isGuest(): bool
    {
        return $this->customerId === null;
    }

    public function tokenHash(): ?string
    {
        return $this->guestToken === null ? null : hash('sha256', $this->guestToken);
    }
}
