<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

/** Status kiriman satu order untuk ditampilkan ke pembeli. */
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
    ) {}

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }
}
