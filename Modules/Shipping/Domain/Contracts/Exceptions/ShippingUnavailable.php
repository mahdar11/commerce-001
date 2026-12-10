<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts\Exceptions;

use RuntimeException;

/** Ongkir tidak bisa dihitung (kurir gagal, belum dikonfigurasi). Pesannya aman ditampilkan ke pembeli. */
final class ShippingUnavailable extends RuntimeException
{
    public static function tariff(): self
    {
        return new self('Ongkir belum bisa dihitung, coba lagi.');
    }
}
