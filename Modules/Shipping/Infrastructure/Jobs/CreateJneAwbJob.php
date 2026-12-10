<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Jobs;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Order\Domain\Contracts\ShippableOrder;
use Modules\Order\Domain\Contracts\ShippableOrders;
use Modules\Shipping\Domain\Contracts\AwbRequest;
use Modules\Shipping\Domain\Contracts\Exceptions\AwbRejected;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Events\ShipmentAwbCreated;
use Modules\Shipping\Domain\Events\ShipmentAwbFailed;
use Modules\Shipping\Infrastructure\Models\Shipment;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Membuat resi JNE untuk order yang sudah dibayar (FSD §6, aturan 5 di CLAUDE.md). Unik per order;
 * resi yang sudah ada tidak dibuat lagi, sehingga callback PAID ganda tetap satu resi (AC-05).
 * Gangguan JNE diulang dengan backoff; setelah percobaan terakhir admin diberi tahu (AC-06).
 */
final class CreateJneAwbJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Percobaan pertama + 5 ulangan. */
    public int $tries = 6;

    /** Kunci unik bertahan lebih lama dari total backoff (±4,4 jam). */
    public int $uniqueFor = 86_400;

    public function __construct(public readonly int $orderId)
    {
        $this->onQueue('shipping');
    }

    public function uniqueId(): string
    {
        return (string) $this->orderId;
    }

    /** @return list<int> detik: 1, 5, 15, 60, 180 menit */
    public function backoff(): array
    {
        return [60, 300, 900, 3600, 10800];
    }

    public function handle(ShippingProvider $courier, ShippableOrders $orders, Dispatcher $events, LoggerInterface $log): void
    {
        $shipment = Shipment::query()->where('order_id', $this->orderId)->first();

        if ($shipment === null || $shipment->awb_number !== null) {
            return;
        }

        $order = $orders->find($this->orderId);
        if ($order === null || ! $order->readyToShip) {
            $log->info('Resi JNE tidak dibuat: order tidak siap dikirim', ['order_id' => $this->orderId]);

            return;
        }

        try {
            $awb = $courier->createShipment($this->request($shipment, $order));
        } catch (AwbRejected $e) {
            $this->fail($e);

            return;
        }

        // Hanya mengisi resi yang masih kosong: admin bisa saja sudah memasukkan resi manual.
        $updated = Shipment::query()->whereKey($shipment->id)->whereNull('awb_number')->update([
            'awb_number' => $awb->number,
            'status' => 'awb_created',
            'awb_error' => null,
            'awb_failed_at' => null,
            'raw_response' => json_encode($awb->response, JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);

        if ($updated === 1) {
            $events->dispatch(new ShipmentAwbCreated($this->orderId, $shipment->id, $awb->number));
        }
    }

    /** Semua percobaan habis atau JNE menolak: catat alasan untuk admin dan beri tahu mereka. */
    public function failed(?Throwable $exception): void
    {
        $reason = $exception instanceof AwbRejected || $exception instanceof ShippingUnavailable
            ? $exception->getMessage()
            : ShippingUnavailable::awb()->getMessage();
        $reason = mb_substr($reason, 0, 255);

        $updated = Shipment::query()->where('order_id', $this->orderId)->whereNull('awb_number')->update([
            'awb_error' => $reason,
            'awb_failed_at' => now(),
            'updated_at' => now(),
        ]);

        $order = app(ShippableOrders::class)->find($this->orderId);
        if ($updated > 0 && $order !== null) {
            app(Dispatcher::class)->dispatch(new ShipmentAwbFailed($this->orderId, $order->number, $reason));
        }

        app(LoggerInterface::class)->error('Resi JNE gagal dibuat', ['order_id' => $this->orderId, 'reason' => $reason]);
    }

    private function request(Shipment $shipment, ShippableOrder $order): AwbRequest
    {
        return new AwbRequest(
            orderNumber: $order->number,
            originCode: $shipment->origin_code,
            destinationCode: $shipment->destination_code,
            service: $shipment->service_code,
            weightG: $shipment->weight_g,
            qty: $order->itemQty,
            goodsValue: $order->goodsValue,
            insured: $order->insured,
            receiverName: $order->recipientName,
            receiverPhone: $order->phone,
            receiverAddress: $order->addressLine,
            receiverDistrict: $order->district,
            receiverCity: $order->city,
            receiverZip: $order->postalCode,
        );
    }
}
