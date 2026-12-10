<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Exceptions;

use DomainException;

/** Aksi admin pada order ditolak; pesannya ditampilkan di form ($field). */
final class AdminOrderActionRejected extends DomainException
{
    public function __construct(string $message, public readonly string $field = 'order')
    {
        parent::__construct($message);
    }

    public static function statusChanged(): self
    {
        return new self('Status pesanan sudah berubah. Muat ulang halaman.');
    }

    public static function noAwb(): self
    {
        return new self('Pesanan belum punya nomor resi.');
    }

    public static function awbNotAllowed(): self
    {
        return new self('Resi hanya untuk pesanan yang sudah dibayar dan belum dikirim.');
    }

    public static function paidCancellation(): self
    {
        return new self('Pesanan yang sudah dibayar belum bisa dibatalkan dari panel (perlu refund).');
    }

    public static function holdNotAllowed(): self
    {
        return new self('Hanya pesanan berstatus Diterima yang bisa ditahan.');
    }

    public static function alreadyHeld(): self
    {
        return new self('Pesanan ini sudah ditahan.');
    }
}
