<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Services;

use Modules\Shipping\Domain\Contracts\Shipments;
use Modules\Shipping\Domain\Contracts\ShipmentSummary;
use Modules\Shipping\Domain\Contracts\ShippingQuote;
use Modules\Shipping\Domain\Contracts\ShippingQuotes;
use Modules\Shipping\Infrastructure\Models\Shipment;

final class EloquentShipments implements Shipments
{
    public function open(int $orderId, ShippingQuotes $quotes, ShippingQuote $chosen): void
    {
        Shipment::create([
            'order_id' => $orderId,
            'courier' => 'jne',
            'service_code' => $chosen->service,
            'service_name' => $chosen->name,
            'origin_code' => $quotes->originCode,
            'destination_code' => $quotes->destinationCode,
            'weight_g' => $quotes->weightG,
            'cost' => $chosen->cost->amount,
            'etd_from' => $chosen->etdFrom,
            'etd_to' => $chosen->etdTo,
        ]);
    }

    public function forOrder(int $orderId): ?ShipmentSummary
    {
        $shipment = Shipment::query()->where('order_id', $orderId)->first();

        return $shipment === null ? null : new ShipmentSummary($shipment->service_name, $shipment->awb_number, $shipment->status);
    }
}
