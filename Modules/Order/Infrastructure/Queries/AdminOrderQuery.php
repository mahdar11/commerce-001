<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Queries;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Customer\Domain\Contracts\CustomerProfiles;
use Modules\Identity\Domain\Contracts\AdminDirectory;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Shipping\Domain\Contracts\Shipments;

/**
 * Daftar dan detail order untuk panel admin (FSD §8). Filter "awb_failed" berisi order yang resi
 * otomatisnya gagal dan belum diisi manual (AC-06).
 *
 * @phpstan-type AdminOrderRow array{ulid: string, number: string, created_at: string, status: string, status_label: string, recipient: string, grand_total: int, item_count: int, awb_number: string|null, awb_failed: bool, label_ready: bool}
 */
final class AdminOrderQuery
{
    public const AWB_FAILED = 'awb_failed';

    /** Status order yang labelnya boleh dicetak (bila resi sudah terbit): disiapkan atau dicetak ulang saat dikirim. */
    public const LABEL_STATUSES = [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped];

    private const PER_PAGE = 25;

    private const ACTORS = [
        'customer' => 'Pembeli',
        'admin' => 'Admin',
        'payment' => 'Xendit',
        'shipping' => 'Pengiriman',
        'system' => 'Sistem',
    ];

    public function __construct(
        private readonly Shipments $shipments,
        private readonly CustomerProfiles $customers,
        private readonly CustomerOrders $orders,
        private readonly AdminDirectory $admins,
        private readonly Config $config,
    ) {}

    /** @return list<string> nilai filter yang dikenal */
    public static function filters(): array
    {
        return [...array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases()), self::AWB_FAILED];
    }

    /**
     * @return LengthAwarePaginator<int, AdminOrderRow>
     */
    public function paginate(?string $filter, string $search): LengthAwarePaginator
    {
        $query = Order::query()->withSum('items as item_count', 'qty');

        if ($filter === self::AWB_FAILED) {
            $query->whereIn('id', $this->shipments->orderIdsWithFailedAwb());
        } elseif ($filter !== null) {
            $query->where('status', $filter);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('order_number', 'ilike', $like)
                ->orWhereRaw("shipping_address->>'recipient_name' ilike ?", [$like]));
        }

        $page = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();
        $shipments = $this->shipments->forOrders(array_values(array_map(fn (Order $o) => $o->id, $page->items())));

        /** @var LengthAwarePaginator<int, AdminOrderRow> */
        return $page->through(fn (Order $order) => [
            'ulid' => $order->ulid,
            'number' => $order->order_number,
            'created_at' => $order->created_at->toIso8601String(),
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'recipient' => is_string($order->shipping_address['recipient_name'] ?? null) ? $order->shipping_address['recipient_name'] : '',
            'grand_total' => $order->grand_total,
            'item_count' => (int) $order->getAttribute('item_count'),
            'awb_number' => ($shipments[$order->id] ?? null)?->awbNumber,
            'awb_failed' => ($shipments[$order->id] ?? null)?->awbFailed() ?? false,
            'label_ready' => ($shipments[$order->id] ?? null)?->awbNumber !== null && in_array($order->status, self::LABEL_STATUSES, true),
        ]);
    }

    /** @return array<string, int> jumlah order per status, plus awb_failed */
    public function counts(): array
    {
        $counts = array_fill_keys(self::filters(), 0);

        foreach (Order::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') as $status => $total) {
            $counts[(string) $status] = (int) $total;
        }
        $counts[self::AWB_FAILED] = count($this->shipments->orderIdsWithFailedAwb());

        return $counts;
    }

    /**
     * @param  list<string>  $ulids
     * @return non-empty-list<int> id order, urut sesuai $ulids (ulid tidak dikenal sudah ditolak validasi)
     */
    public function idsForUlids(array $ulids): array
    {
        $ids = Order::query()->whereIn('ulid', $ulids)->pluck('id', 'ulid');
        $ordered = [];
        foreach ($ulids as $ulid) {
            if (isset($ids[$ulid])) {
                $ordered[] = (int) $ids[$ulid];
            }
        }

        return $ordered === [] ? throw new \InvalidArgumentException('Tidak ada pesanan yang dikenal.') : $ordered;
    }

    /**
     * Kapan pesanan diterima selesai sendiri, atau siapa yang menahannya karena komplain.
     *
     * @return array{auto_complete_at: string|null, held_at: string|null, hold_reason: string|null, held_by: string|null}|null
     */
    private function completion(Order $order): ?array
    {
        if ($order->status !== OrderStatus::Delivered) {
            return null;
        }

        $held = $order->completion_held_at !== null;
        $heldBy = $order->completion_held_by;

        return [
            'auto_complete_at' => $held || $order->delivered_at === null
                ? null
                : $order->delivered_at->copy()->addDays((int) $this->config->get('order.auto_complete_days', 3))->toIso8601String(),
            'held_at' => $order->completion_held_at?->toIso8601String(),
            'hold_reason' => $order->completion_hold_reason,
            'held_by' => $heldBy === null ? null : ($this->admins->names([$heldBy])[$heldBy] ?? 'Admin'),
        ];
    }

    public function find(string $ulid): ?Order
    {
        return Order::query()->where('ulid', strtolower($ulid))->first();
    }

    /** @return array<string, mixed> */
    public function detail(Order $order): array
    {
        $customer = $this->customers->find($order->customer_id);
        $shipment = $this->shipments->forOrder($order->id);

        return [
            ...$this->orders->detail($order),
            'customer' => $customer === null ? null : ['name' => $customer->name, 'email' => $customer->email],
            'shipment' => $shipment === null ? null : [
                'service_name' => $shipment->serviceName,
                'awb_number' => $shipment->awbNumber,
                'status' => $shipment->status,
                'status_label' => $shipment->statusLabel(),
                'awb_error' => $shipment->awbFailed() ? $shipment->awbError : null,
                'awb_failed_at' => $shipment->awbFailed() ? $shipment->awbFailedAt?->format(DATE_ATOM) : null,
                'shipped_at' => $shipment->shippedAt?->format(DATE_ATOM),
                'delivered_at' => $shipment->deliveredAt?->format(DATE_ATOM),
                'tracking' => $this->orders->tracking($order->id),
            ],
            'completion' => $this->completion($order),
            'history' => array_values(OrderStatusHistory::query()
                ->where('order_id', $order->id)
                ->orderBy('id')
                ->get()
                ->map(fn (OrderStatusHistory $h) => [
                    'from_status' => $h->from_status,
                    'to_status' => $h->to_status,
                    'to_label' => OrderStatus::tryFrom($h->to_status)?->label() ?? $h->to_status,
                    'actor' => self::ACTORS[$h->actor_type] ?? $h->actor_type,
                    'reason' => $h->reason,
                    'created_at' => $h->created_at->toIso8601String(),
                ])
                ->all()),
        ];
    }
}
