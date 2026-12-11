<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Customer\Domain\Contracts\CustomerProfiles;
use Modules\Identity\Domain\Contracts\AdminDirectory;
use Modules\Order\Application\CompletionSchedule;
use Modules\Order\Application\OrderRetention;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Shipping\Domain\Contracts\Shipments;

/**
 * Daftar dan detail order untuk panel admin (FSD §8). Filter "awb_failed" berisi order yang resi
 * otomatisnya gagal dan belum diisi manual (AC-06).
 *
 * @phpstan-type AdminOrderRow array{ulid: string, number: string, created_at: string, status: string, status_label: string, recipient: string, grand_total: int, item_count: int, awb_number: string|null, awb_failed: bool, complaint_open: bool, label_ready: bool}
 */
final class AdminOrderQuery
{
    public const AWB_FAILED = 'awb_failed';

    /** Pesanan dengan komplain pembeli yang belum diselesaikan. */
    public const COMPLAINT = 'complaint';

    /** Pesanan milik akun yang dihapus (NFR-10); tidak muncul di filter lain. */
    public const ARCHIVED = 'archived';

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
        private readonly CompletionSchedule $schedule,
        private readonly OrderRetention $retention,
    ) {}

    /** @return list<string> nilai filter yang dikenal */
    public static function filters(): array
    {
        return [...array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases()), self::AWB_FAILED, self::COMPLAINT, self::ARCHIVED];
    }

    /**
     * @return LengthAwarePaginator<int, AdminOrderRow>
     */
    public function paginate(?string $filter, string $search): LengthAwarePaginator
    {
        $query = Order::query()->withSum('items as item_count', 'qty');
        $filter === self::ARCHIVED ? $query->whereNotNull('archived_at') : $query->whereNull('archived_at');

        if ($filter === self::AWB_FAILED) {
            $query->whereIn('id', $this->shipments->orderIdsWithFailedAwb());
        } elseif ($filter === self::COMPLAINT) {
            $query->whereIn('id', OrderComplaint::query()->whereNull('resolved_at')->select('order_id'));
        } elseif ($filter !== null && $filter !== self::ARCHIVED) {
            $query->where('status', $filter);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('order_number', 'ilike', $like)
                ->orWhereRaw("shipping_address->>'recipient_name' ilike ?", [$like]));
        }

        $page = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();
        $ids = array_values(array_map(fn (Order $o) => $o->id, $page->items()));
        $shipments = $this->shipments->forOrders($ids);
        $openComplaints = array_flip(OrderComplaint::query()->whereIn('order_id', $ids)->whereNull('resolved_at')->pluck('order_id')->map(fn (mixed $id) => (int) $id)->all());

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
            'complaint_open' => isset($openComplaints[$order->id]),
            'label_ready' => ($shipments[$order->id] ?? null)?->awbNumber !== null && in_array($order->status, self::LABEL_STATUSES, true),
        ]);
    }

    /** @return array<string, int> jumlah order per status, plus awb_failed dan complaint, tanpa arsip */
    public function counts(): array
    {
        $counts = array_fill_keys(self::filters(), 0);

        foreach (Order::query()->whereNull('archived_at')->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') as $status => $total) {
            $counts[(string) $status] = (int) $total;
        }
        $counts[self::AWB_FAILED] = count($this->shipments->orderIdsWithFailedAwb());
        $counts[self::COMPLAINT] = OrderComplaint::query()->whereNull('resolved_at')->count();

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
     * Komplain pembeli, plus nama admin yang menyelesaikannya.
     *
     * @return array<string, string|null>|null
     */
    private function complaint(Order $order): ?array
    {
        $complaint = $this->orders->complaint($order->id);
        if ($complaint === null) {
            return null;
        }
        $resolverId = OrderComplaint::query()->where('order_id', $order->id)->value('resolved_by');

        return [
            ...$complaint,
            'resolved_by' => $resolverId === null ? null : ($this->admins->names([(int) $resolverId])[(int) $resolverId] ?? 'Admin'),
        ];
    }

    public function find(string $ulid, bool $includeArchived = false): ?Order
    {
        return Order::query()
            ->where('ulid', strtolower($ulid))
            ->when(! $includeArchived, fn (Builder $q) => $q->whereNull('archived_at'))
            ->first();
    }

    /** @return array<string, mixed> */
    public function detail(Order $order): array
    {
        $customer = $this->customers->find($order->customer_id);
        $shipment = $this->shipments->forOrder($order->id);
        // Tautan invoice milik akun pembeli; admin tidak masuk lewat guard web.
        $base = $this->orders->detail($order);
        unset($base['invoice_url']);

        return [
            ...$base,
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
            'archive' => $order->archived_at === null ? null : [
                'erase_on' => $this->retention->eraseOn($order)->toDateString(),
                'erased' => $order->personal_data_erased_at !== null,
            ],
            'complaint' => $this->complaint($order),
            // Pesanan diterima tanpa komplain selesai sendiri pada waktu ini.
            'auto_complete_at' => $order->status === OrderStatus::Delivered && ! OrderComplaint::query()->where('order_id', $order->id)->exists()
                ? $this->schedule->deadline($order)?->toIso8601String()
                : null,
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
