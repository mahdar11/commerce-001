<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\Contracts\Exceptions;

use DomainException;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Voucher tidak bisa dipakai. Pesannya aman ditampilkan ke pembeli. */
final class VoucherRejected extends DomainException
{
    private function __construct(string $message, public readonly string $errorCode)
    {
        parent::__construct($message);
    }

    /** Juga untuk voucher nonaktif atau terhapus. */
    public static function notFound(): self
    {
        return new self('Kode voucher tidak ditemukan.', 'VOUCHER_NOT_FOUND');
    }

    public static function notStarted(): self
    {
        return new self('Voucher ini belum berlaku.', 'VOUCHER_NOT_STARTED');
    }

    public static function ended(): self
    {
        return new self('Voucher ini sudah berakhir.', 'VOUCHER_ENDED');
    }

    public static function notForResellers(): self
    {
        return new self('Voucher ini tidak berlaku untuk akun reseller.', 'VOUCHER_NOT_FOR_RESELLERS');
    }

    public static function noEligibleItems(): self
    {
        return new self('Voucher ini tidak berlaku untuk barang di keranjang Anda.', 'VOUCHER_NO_ELIGIBLE_ITEMS');
    }

    public static function belowMinimum(Money $minimum, bool $limitedToCategories): self
    {
        return new self(
            "Belanja minimal {$minimum->format()} untuk ".($limitedToCategories ? 'barang yang didukung voucher ini.' : 'memakai voucher ini.'),
            'VOUCHER_BELOW_MINIMUM',
        );
    }

    public static function quotaExhausted(): self
    {
        return new self('Kuota voucher ini sudah habis.', 'VOUCHER_QUOTA_EXHAUSTED');
    }

    public static function customerLimitReached(): self
    {
        return new self('Anda sudah memakai voucher ini sampai batasnya.', 'VOUCHER_CUSTOMER_LIMIT');
    }
}
