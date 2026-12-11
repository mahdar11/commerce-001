<?php

declare(strict_types=1);

namespace Modules\Order\Application;

use Carbon\CarbonImmutable;
use Modules\Order\Infrastructure\Models\Order;

/**
 * Masa simpan pesanan milik akun yang dihapus: 10 tahun sejak akhir tahun buku (UU KUP Pasal 28 ayat
 * 11, UU 8/1997). Tahun buku = tahun kalender WIB dari tanggal bayar.
 */
final class OrderRetention
{
    public const YEARS = 10;

    private const TIMEZONE = 'Asia/Jakarta';

    /** Hari pertama data pribadi pesanan ini boleh dihapus. */
    public function eraseOn(Order $order): CarbonImmutable
    {
        return CarbonImmutable::instance($order->paid_at ?? $order->created_at)
            ->setTimezone(self::TIMEZONE)
            ->startOfYear()
            ->addYears(self::YEARS + 1);
    }

    /** Pesanan yang dibayar sebelum waktu ini sudah lewat masa simpannya. */
    public function expiredBefore(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfYear()->subYears(self::YEARS);
    }
}
