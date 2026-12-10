<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts\Exceptions;

use DomainException;

/** Resi manual dari admin ditolak. $field menentukan field form yang menerima pesan. */
final class AwbAssignmentRejected extends DomainException
{
    private function __construct(string $message, public readonly string $field)
    {
        parent::__construct($message);
    }

    public static function alreadyAssigned(): self
    {
        return new self('Pesanan ini sudah punya nomor resi.', 'order');
    }

    public static function numberTaken(): self
    {
        return new self('Nomor resi ini sudah dipakai pesanan lain.', 'awb_number');
    }

    public static function noShipment(): self
    {
        return new self('Pesanan ini tidak punya data pengiriman.', 'order');
    }
}
