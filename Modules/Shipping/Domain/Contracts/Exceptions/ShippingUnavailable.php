<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts\Exceptions;

use RuntimeException;

/** Kurir tidak bisa dihubungi atau belum dikonfigurasi. Pesannya aman ditampilkan ke pembeli dan admin. */
final class ShippingUnavailable extends RuntimeException
{
    public static function tariff(): self
    {
        return new self('Ongkir belum bisa dihitung, coba lagi.');
    }

    /** Gangguan sementara saat membuat resi; job akan mencoba lagi. */
    public static function awb(): self
    {
        return new self('Resi JNE belum bisa dibuat.');
    }

    /** Tracking tidak bisa diambil (gangguan atau belum dikonfigurasi); dicoba lagi di sinkron berikutnya. */
    public static function tracking(): self
    {
        return new self('Tracking JNE belum bisa diambil.');
    }
}
