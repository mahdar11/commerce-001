<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use DateTimeImmutable;

/** Status kiriman satu order untuk ditampilkan ke pembeli dan admin. */
final readonly class ShipmentSummary
{
    private const LABELS = [
        'pending' => 'Menunggu resi',
        'awb_created' => 'Resi terbit',
        'in_transit' => 'Dalam perjalanan',
        'delivered' => 'Diterima',
        'delivery_failed' => 'Gagal kirim',
    ];

    public function __construct(
        public string $serviceName,
        public ?string $awbNumber,
        public string $status,
        /** Alasan resi otomatis gagal setelah semua percobaan; null bila tidak gagal atau resi sudah ada. */
        public ?string $awbError = null,
        public ?DateTimeImmutable $awbFailedAt = null,
        public ?DateTimeImmutable $shippedAt = null,
        public ?DateTimeImmutable $deliveredAt = null,
    ) {}

    public static function labelFor(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    public function awbFailed(): bool
    {
        return $this->awbNumber === null && $this->awbFailedAt !== null;
    }

    public function statusLabel(): string
    {
        return self::labelFor($this->status);
    }
}
