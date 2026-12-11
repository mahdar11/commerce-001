<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Listeners;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Modules\Order\Domain\Events\OrderPersonalDataErased;
use Modules\Shipping\Infrastructure\Models\Shipment;
use Modules\Shipping\Infrastructure\Models\ShipmentTracking;

/** Label PDF memuat alamat; respons JNE dan tracking bisa memuat nama penerima. Nomor resi tetap disimpan. */
final class EraseShipmentPersonalData
{
    public function __construct(
        private readonly FilesystemFactory $storage,
        private readonly Repository $config,
    ) {}

    public function handle(OrderPersonalDataErased $event): void
    {
        $shipment = Shipment::query()->where('order_id', $event->orderId)->first();
        if ($shipment === null) {
            return;
        }

        ShipmentTracking::query()->where('shipment_id', $shipment->id)->delete();
        Shipment::query()->whereKey($shipment->id)->update(['raw_response' => null, 'awb_error' => null, 'label_path' => null]);
        if ($shipment->label_path !== null) {
            $this->storage->disk((string) $this->config->get('shipping.labels.disk', 'local'))->delete($shipment->label_path);
        }
    }
}
