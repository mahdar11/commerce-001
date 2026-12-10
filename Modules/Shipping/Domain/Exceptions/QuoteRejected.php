<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Exceptions;

use DomainException;

/** Permintaan ongkir ditolak karena input pembeli; dipetakan ke error validasi pada $field. */
final class QuoteRejected extends DomainException
{
    private function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function unknownAddress(): self
    {
        return new self('address_id', 'Pilih alamat dari buku alamat Anda.');
    }

    public static function emptyCart(): self
    {
        return new self('cart', 'Keranjang masih kosong.');
    }
}
