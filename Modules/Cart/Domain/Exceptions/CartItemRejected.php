<?php

declare(strict_types=1);

namespace Modules\Cart\Domain\Exceptions;

use DomainException;

/**
 * Perubahan keranjang ditolak. $field menentukan field mana yang menerima pesan di respons 422.
 */
final class CartItemRejected extends DomainException
{
    private function __construct(string $message, public readonly string $field)
    {
        parent::__construct($message);
    }

    public static function unavailable(): self
    {
        return new self('Varian ini tidak tersedia.', 'variant_id');
    }

    public static function noLongerAvailable(): self
    {
        return new self('Varian ini sudah tidak tersedia; hapus dari keranjang.', 'qty');
    }

    public static function tooManyOfVariant(int $max, int $inCart): self
    {
        return new self("Maksimal {$max} per varian; sudah ada {$inCart} di keranjang.", 'qty');
    }

    public static function tooManyLines(int $max): self
    {
        return new self("Keranjang maksimal {$max} jenis barang.", 'variant_id');
    }

    public static function notEnoughStock(int $available): self
    {
        return new self($available === 0 ? 'Stok habis.' : "Stok tersisa {$available}.", 'qty');
    }
}
