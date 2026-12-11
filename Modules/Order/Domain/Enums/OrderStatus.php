<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Enums;

/**
 * Status order dan transisi yang sah (FSD §7).
 */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case DeliveryFailed = 'delivery_failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, match ($this) {
            self::PendingPayment => [self::Paid, self::Cancelled, self::Expired],
            self::Paid => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::DeliveryFailed],
            self::DeliveryFailed => [self::Shipped, self::Cancelled],
            self::Delivered => [self::Completed],
            self::Completed, self::Cancelled, self::Expired => [],
        }, true);
    }

    /**
     * Status yang berarti barang sudah dibayar dan tetap terjual.
     *
     * @return list<string>
     */
    public static function sold(): array
    {
        return array_map(fn (self $status) => $status->value, [
            self::Paid, self::Processing, self::Shipped, self::Delivered, self::Completed, self::DeliveryFailed,
        ]);
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu pembayaran',
            self::Paid => 'Dibayar',
            self::Processing => 'Diproses',
            self::Shipped => 'Dikirim',
            self::Delivered => 'Diterima',
            self::Completed => 'Selesai',
            self::DeliveryFailed => 'Gagal kirim',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }
}
