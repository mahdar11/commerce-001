<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Order\Application\CompletionSchedule;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\Shipping\Domain\Contracts\Shipments;
use Modules\Shipping\Domain\Contracts\TrackingEvent;

/**
 * Order milik satu pembeli. Id internal tidak pernah keluar; URL dan API memakai ulid (FSD §1).
 *
 * @phpstan-type OrderSummary array{ulid: string, number: string, status: string, status_label: string, grand_total: int, item_count: int, created_at: string}
 */
final class CustomerOrders
{
    private const PER_PAGE = 20;

    public function __construct(
        private readonly Shipments $shipments,
        private readonly CompletionSchedule $schedule,
    ) {}

    /**
     * @return LengthAwarePaginator<int, OrderSummary>
     */
    public function list(int $customerId): LengthAwarePaginator
    {
        /** @var LengthAwarePaginator<int, OrderSummary> */
        return Order::query()
            ->where('customer_id', $customerId)
            ->withSum('items as item_count', 'qty')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->through(fn (Order $order) => [
                'ulid' => $order->ulid,
                'number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'grand_total' => $order->grand_total,
                'item_count' => (int) $order->getAttribute('item_count'),
                'created_at' => $order->created_at->toIso8601String(),
            ]);
    }

    public function find(int $customerId, string $ulid): ?Order
    {
        return Order::query()->where('customer_id', $customerId)->where('ulid', strtolower($ulid))->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Order $order): array
    {
        $order->loadMissing('items');

        return [
            'ulid' => $order->ulid,
            'number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'subtotal' => $order->subtotal,
            'discount_total' => $order->discount_total,
            'voucher_code' => $order->voucher_code,
            'shipping_cost' => $order->shipping_cost,
            'insurance_cost' => $order->insurance_cost,
            'grand_total' => $order->grand_total,
            'total_weight_g' => $order->total_weight_g,
            'shipping_address' => $order->shipping_address,
            'notes' => $order->notes,
            'payment_expires_at' => $order->payment_expires_at->toIso8601String(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'cancel_reason' => $order->cancel_reason,
            'created_at' => $order->created_at->toIso8601String(),
            'can_cancel' => $order->status === OrderStatus::PendingPayment,
            // Sama dengan syarat POST /orders/{ulid}/payment; server tetap mengecek ulang.
            'can_pay' => $order->status === OrderStatus::PendingPayment && $order->payment_expires_at->isFuture(),
            // Invoice PDF ada sejak order dibayar, termasuk bila kemudian dibatalkan (ditandai di dokumen).
            'invoice_url' => $order->paid_at === null ? null : "/account/orders/{$order->ulid}/invoice",
            'complaint' => $this->complaint($order->id),
            // Batas ajukan komplain; null bila tidak bisa (belum diterima, sudah komplain, atau lewat).
            'can_complain_until' => $this->complaintDeadline($order),
            'shipment' => $this->shipment($order->id),
            'items' => $order->items->map(fn (OrderItem $item) => [
                'variant_id' => $item->variant_id,
                'product_name' => $item->product_name,
                'variant_label' => $item->variant_label,
                'sku' => $item->sku,
                'unit_price' => $item->unit_price,
                'qty' => $item->qty,
                'line_total' => $item->line_total,
            ])->all(),
        ];
    }

    /** @return array{service_name: string, awb_number: string|null, status: string, status_label: string, delivered_at: string|null, tracking: list<array{occurred_at: string, description: string, location: string|null}>}|null */
    private function shipment(int $orderId): ?array
    {
        $shipment = $this->shipments->forOrder($orderId);

        return $shipment === null ? null : [
            'service_name' => $shipment->serviceName,
            'awb_number' => $shipment->awbNumber,
            'status' => $shipment->status,
            'status_label' => $shipment->statusLabel(),
            'delivered_at' => $shipment->deliveredAt?->format(DATE_ATOM),
            'tracking' => $this->tracking($orderId),
        ];
    }

    /**
     * @return array{category: string, category_label: string, description: string, created_at: string, resolved_at: string|null, resolution_note: string|null}|null
     */
    public function complaint(int $orderId): ?array
    {
        $complaint = OrderComplaint::query()->where('order_id', $orderId)->first();

        return $complaint === null ? null : [
            'category' => $complaint->category->value,
            'category_label' => $complaint->category->label(),
            'description' => $complaint->description,
            'created_at' => $complaint->created_at->toIso8601String(),
            'resolved_at' => $complaint->resolved_at?->toIso8601String(),
            'resolution_note' => $complaint->resolution_note,
        ];
    }

    private function complaintDeadline(Order $order): ?string
    {
        $deadline = $this->schedule->deadline($order);
        if ($deadline === null || ! $deadline->isFuture() || OrderComplaint::query()->where('order_id', $order->id)->exists()) {
            return null;
        }

        return $deadline->toIso8601String();
    }

    /** @return list<array{occurred_at: string, description: string, location: string|null}> */
    public function tracking(int $orderId): array
    {
        return array_map(fn (TrackingEvent $event) => [
            'occurred_at' => $event->occurredAt->format(DATE_ATOM),
            'description' => $event->description,
            'location' => $event->location,
        ], $this->shipments->trackingFor($orderId));
    }
}
