<?php

declare(strict_types=1);

namespace Modules\Shipping\Application;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Order\Domain\Contracts\ShippableOrders;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\TrackingEvent;
use Modules\Shipping\Domain\Contracts\TrackingResult;
use Modules\Shipping\Domain\Events\ShipmentDelivered;
use Modules\Shipping\Domain\Events\ShipmentDeliveryFailed;
use Modules\Shipping\Infrastructure\Models\Shipment;
use Modules\Shipping\Infrastructure\Models\ShipmentTracking;
use Psr\Log\LoggerInterface;

/**
 * Sinkron tracking (FSD §6): kiriman yang sudah diserahkan ke kurir dan belum selesai ditanya
 * ke kurir; riwayat baru disimpan, status hanya bergerak maju. Perubahan ke "diterima" atau
 * "gagal kirim" memakai UPDATE bersyarat, jadi event (dan email) terkirim sekali walau sinkron
 * berjalan berulang atau bersamaan.
 */
final class SyncTracking
{
    /** Status kiriman yang masih diikuti. delivery_failed ditangani CS, tidak disinkron lagi. */
    private const OPEN = ['awb_created', 'in_transit'];

    public function __construct(
        private readonly ShippingProvider $provider,
        private readonly ShippableOrders $orders,
        private readonly Dispatcher $events,
        private readonly LoggerInterface $log,
    ) {}

    /** @return list<int> */
    public function dueShipmentIds(): array
    {
        return array_values(Shipment::query()
            ->whereNotNull('awb_number')
            ->whereNotNull('shipped_at')
            ->whereIn('status', self::OPEN)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /**
     * @return array{awb: string|null, status: string, reachable: bool} status kiriman setelah sinkron;
     *                                                                  reachable false bila kurir tidak bisa dihubungi
     */
    public function syncShipment(int $shipmentId): array
    {
        $shipment = Shipment::query()->find($shipmentId);
        if ($shipment === null || $shipment->awb_number === null || $shipment->shipped_at === null || ! in_array($shipment->status, self::OPEN, true)) {
            return ['awb' => $shipment?->awb_number, 'status' => $shipment->status ?? 'unknown', 'reachable' => true];
        }

        try {
            $result = $this->provider->track($shipment->awb_number, $shipment->shipped_at->toDateTimeImmutable());
        } catch (ShippingUnavailable) {
            $this->log->warning('Tracking dilewati, dicoba lagi di sinkron berikutnya', ['shipment' => $shipment->id]);

            return ['awb' => $shipment->awb_number, 'status' => $shipment->status, 'reachable' => false];
        }

        DB::transaction(fn () => $this->apply($shipment, $result));

        return ['awb' => $shipment->awb_number, 'status' => (string) Shipment::query()->whereKey($shipment->id)->value('status'), 'reachable' => true];
    }

    private function apply(Shipment $shipment, TrackingResult $result): void
    {
        $this->storeEvents($shipment->id, $result->events);
        $open = Shipment::query()->whereKey($shipment->id)->whereIn('status', self::OPEN);

        switch ($result->status) {
            case TrackingResult::DELIVERED:
                $deliveredAt = $result->deliveredAt ?? Carbon::now()->toDateTimeImmutable();
                if ($open->update(['status' => 'delivered', 'delivered_at' => Carbon::instance($deliveredAt), 'updated_at' => now()]) === 1) {
                    $this->events->dispatch(new ShipmentDelivered($shipment->order_id, $shipment->id, (string) $shipment->awb_number, $deliveredAt));
                }
                break;

            case TrackingResult::FAILED:
                if ($open->update(['status' => 'delivery_failed', 'updated_at' => now()]) === 1) {
                    $this->events->dispatch(new ShipmentDeliveryFailed(
                        $shipment->order_id,
                        $this->orders->find($shipment->order_id)->number ?? (string) $shipment->order_id,
                        (string) $shipment->awb_number,
                        $result->lastStatus ?? 'Gagal kirim',
                    ));
                }
                break;

            case TrackingResult::IN_TRANSIT:
                Shipment::query()->whereKey($shipment->id)->where('status', 'awb_created')->update(['status' => 'in_transit', 'updated_at' => now()]);
                break;
        }
    }

    /** @param list<TrackingEvent> $events */
    private function storeEvents(int $shipmentId, array $events): void
    {
        if ($events === []) {
            return;
        }

        ShipmentTracking::query()->insertOrIgnore(array_map(fn (TrackingEvent $event) => [
            'shipment_id' => $shipmentId,
            'occurred_at' => Carbon::instance($event->occurredAt)->utc()->format('Y-m-d H:i:sP'),
            'code' => $event->code,
            'description' => $event->description,
            'location' => $event->location,
            'raw' => $event->raw === [] ? null : json_encode($event->raw, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ], $events));
    }
}
