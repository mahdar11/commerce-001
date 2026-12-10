<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts\Exceptions;

use RuntimeException;

/**
 * Kurir menolak data resi (mis. kode tujuan tidak valid). Mengulang tidak akan berhasil, jadi
 * job langsung gagal dan admin diberi tahu untuk memperbaiki data atau memasukkan resi manual.
 */
final class AwbRejected extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self('JNE menolak data resi: '.mb_substr(trim($reason) === '' ? 'tanpa alasan' : trim($reason), 0, 200));
    }
}
