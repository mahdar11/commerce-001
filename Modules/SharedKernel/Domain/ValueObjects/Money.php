<?php

declare(strict_types=1);

namespace Modules\SharedKernel\Domain\ValueObjects;

use InvalidArgumentException;

/**
 * Uang dalam rupiah utuh (integer, tanpa desimal). Aturan 1 di CLAUDE.md.
 */
final readonly class Money
{
    private function __construct(public int $amount) {}

    public static function of(int $rupiah): self
    {
        if ($rupiah < 0) {
            throw new InvalidArgumentException('Nilai uang tidak boleh negatif.');
        }

        return new self($rupiah);
    }

    public function add(self $other): self
    {
        return new self($this->amount + $other->amount);
    }

    public function minus(self $other): self
    {
        return self::of($this->amount - $other->amount);
    }

    public function times(int $quantity): self
    {
        return self::of($this->amount * $quantity);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount;
    }

    public function format(): string
    {
        return 'Rp'.number_format($this->amount, 0, ',', '.');
    }
}
