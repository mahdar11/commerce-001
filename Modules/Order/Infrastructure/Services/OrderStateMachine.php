<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use LogicException;
use Modules\Inventory\Domain\Contracts\CommitsOrderReservations;
use Modules\Inventory\Domain\Contracts\ReleasesOrderReservations;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Events\OrderCancelled;
use Modules\Order\Domain\Events\OrderCompleted;
use Modules\Order\Domain\Events\OrderExpired;
use Modules\Order\Domain\Events\OrderPaid;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Promotion\Domain\Contracts\ReleasesOrderVouchers;

/**
 * Satu-satunya jalan mengubah status order (FSD §7). Optimistic: UPDATE … WHERE status = :from,
 * jadi dua proses tidak bisa memindahkan status yang sama dua kali.
 */
final class OrderStateMachine
{
    public function __construct(
        private readonly ReleasesOrderReservations $releases,
        private readonly CommitsOrderReservations $commits,
        private readonly ReleasesOrderVouchers $vouchers,
    ) {}

    /**
     * @param  string  $actorType  customer, admin, payment, shipping, system
     *
     * @throws InvalidOrderTransition
     */
    public function transition(int $orderId, OrderStatus $from, OrderStatus $to, string $actorType, ?int $actorId, ?string $reason = null): void
    {
        if (! $from->canTransitionTo($to)) {
            throw InvalidOrderTransition::between($from->value, $to->value);
        }

        // Pembatalan setelah bayar butuh pengembalian stok + refund; belum ada di MVP tahap ini.
        if ($to === OrderStatus::Cancelled && $from !== OrderStatus::PendingPayment) {
            throw new LogicException('Pembatalan order yang sudah dibayar belum didukung.');
        }

        DB::transaction(function () use ($orderId, $from, $to, $actorType, $actorId, $reason): void {
            $updated = Order::query()
                ->whereKey($orderId)
                ->where('status', $from->value)
                ->update(['status' => $to->value, 'updated_at' => now(), ...$this->stamps($to, $reason)]);

            if ($updated === 0) {
                throw InvalidOrderTransition::between($from->value, $to->value);
            }

            OrderStatusHistory::create([
                'order_id' => $orderId,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'reason' => $reason,
            ]);

            if ($from === OrderStatus::PendingPayment && in_array($to, [OrderStatus::Cancelled, OrderStatus::Expired], true)) {
                $this->releases->releaseForOrder($orderId);
                $this->vouchers->releaseForOrder($orderId);
            }

            // Aturan 3: stok dikurangi permanen hanya setelah pembayaran tervalidasi.
            if ($to === OrderStatus::Paid) {
                $this->commits->commitForOrder($orderId);
            }

            $number = (string) Order::query()->whereKey($orderId)->value('order_number');

            match ($to) {
                OrderStatus::Paid => event(new OrderPaid($orderId, $number)),
                OrderStatus::Expired => event(new OrderExpired($orderId, $number)),
                OrderStatus::Cancelled => event(new OrderCancelled($orderId, $number, $actorType)),
                OrderStatus::Completed => event(new OrderCompleted($orderId, $number)),
                default => null,
            };
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function stamps(OrderStatus $to, ?string $reason): array
    {
        return match ($to) {
            OrderStatus::Paid => ['paid_at' => now()],
            OrderStatus::Cancelled => ['cancelled_at' => now(), 'cancel_reason' => $reason],
            OrderStatus::Delivered => ['delivered_at' => now()],
            OrderStatus::Completed => ['completed_at' => now()],
            default => [],
        };
    }
}
