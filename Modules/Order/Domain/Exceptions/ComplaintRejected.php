<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Exceptions;

use DomainException;

/** Komplain pembeli ditolak; pesannya ditampilkan ke pembeli. */
final class ComplaintRejected extends DomainException
{
    public static function notDelivered(): self
    {
        return new self('Komplain bisa diajukan setelah pesanan berstatus Diterima.');
    }

    public static function periodOver(): self
    {
        return new self('Masa komplain untuk pesanan ini sudah lewat. Hubungi kami lewat email bila masih ada kendala.');
    }

    public static function alreadyFiled(): self
    {
        return new self('Komplain untuk pesanan ini sudah dikirim.');
    }
}
