<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Harga reseller yang ditolak saat disimpan. Pesan aman ditampilkan ke admin; field = nama input form.
 */
final class InvalidGroupPrice extends DomainException
{
    private function __construct(string $message, public readonly string $field)
    {
        parent::__construct($message);
    }

    public static function aboveRetail(Money $price, string $sku, Money $retail): self
    {
        return new self("Harga reseller {$price->format()} lebih mahal dari harga retail {$sku} ({$retail->format()}).", 'tiers');
    }

    public static function foreignVariants(): self
    {
        return new self('Pilih varian dari produk ini saja.', 'variant_ids');
    }
}
