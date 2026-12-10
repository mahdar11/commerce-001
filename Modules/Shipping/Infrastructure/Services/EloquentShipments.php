<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Shipping\Domain\Contracts\Exceptions\AwbAssignmentRejected;
use Modules\Shipping\Domain\Contracts\Shipments;
use Modules\Shipping\Domain\Contracts\ShipmentSummary;
use Modules\Shipping\Domain\Contracts\ShippingQuote;
use Modules\Shipping\Domain\Contracts\ShippingQuotes;
use Modules\Shipping\Domain\Contracts\TrackingEvent;
use Modules\Shipping\Domain\Events\ShipmentAwbCreated;
use Modules\Shipping\Infrastructure\Models\Shipment;
use Modules\Shipping\Infrastructure\Models\ShipmentTracking;

final class EloquentShipments implements Shipments
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly Dispatcher $events,
    ) {}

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

        return $shipment === null ? null : $this->summary($shipment);
    }

    public function forOrders(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        $summaries = [];
        foreach (Shipment::query()->whereIn('order_id', $orderIds)->get() as $shipment) {
            $summaries[$shipment->order_id] = $this->summary($shipment);
        }

        return $summaries;
    }

    public function orderIdsWithFailedAwb(): array
    {
        return array_values(Shipment::query()
            ->whereNull('awb_number')
            ->whereNotNull('awb_failed_at')
            ->orderBy('order_id')
            ->pluck('order_id')
            ->map(fn ($id) => (int) $id)
            ->all());
    }

    public function assignAwb(int $orderId, string $awbNumber): void
    {
        $shipmentId = $this->db->transaction(function () use ($orderId, $awbNumber): int {
            $shipment = Shipment::query()->where('order_id', $orderId)->lockForUpdate()->first();

            if ($shipment === null) {
                throw AwbAssignmentRejected::noShipment();
            }
            if ($shipment->awb_number !== null) {
                throw AwbAssignmentRejected::alreadyAssigned();
            }
            if (Shipment::query()->where('awb_number', $awbNumber)->exists()) {
                throw AwbAssignmentRejected::numberTaken();
            }

            try {
                $shipment->forceFill([
                    'awb_number' => $awbNumber,
                    'status' => 'awb_created',
                    'awb_error' => null,
                    'awb_failed_at' => null,
                ])->save();
            } catch (UniqueConstraintViolationException) {
                throw AwbAssignmentRejected::numberTaken();
            }

            return $shipment->id;
        });

        $this->events->dispatch(new ShipmentAwbCreated($orderId, $shipmentId, $awbNumber));
    }

    public function markShipped(int $orderId): void
    {
        Shipment::query()->where('order_id', $orderId)->whereNull('shipped_at')->update(['shipped_at' => now(), 'updated_at' => now()]);
    }

    public function trackingFor(int $orderId): array
    {
        return array_values(ShipmentTracking::query()
            ->whereIn('shipment_id', Shipment::query()->select('id')->where('order_id', $orderId))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ShipmentTracking $row) => new TrackingEvent($row->occurred_at->toDateTimeImmutable(), $row->description, $row->code, $row->location))
            ->all());
    }

    private function summary(Shipment $shipment): ShipmentSummary
    {
        return new ShipmentSummary(
            $shipment->service_name,
            $shipment->awb_number,
            $shipment->status,
            $shipment->awb_error,
            $shipment->awb_failed_at?->toDateTimeImmutable(),
            $shipment->shipped_at?->toDateTimeImmutable(),
            $shipment->delivered_at?->toDateTimeImmutable(),
        );
    }
}
