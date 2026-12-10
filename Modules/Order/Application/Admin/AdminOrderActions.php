<?php

declare(strict_types=1);

namespace Modules\Order\Application\Admin;

use Illuminate\Database\ConnectionInterface;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Exceptions\AdminOrderActionRejected;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Domain\Contracts\Exceptions\AwbAssignmentRejected;
use Modules\Shipping\Domain\Contracts\Shipments;

/**
 * Aksi admin pada order (FSD §7–8). Izin dicek di route; di sini aturan status. Semua transisi
 * lewat OrderStateMachine sehingga riwayat mencatat admin yang melakukannya.
 */
final class AdminOrderActions
{
    public function __construct(
        private readonly OrderStateMachine $machine,
        private readonly Shipments $shipments,
        private readonly ConnectionInterface $db,
    ) {}

    /** Dibayar → diproses: pesanan mulai disiapkan gudang. */
    public function process(Order $order, int $adminId): void
    {
        $this->move($order, OrderStatus::Paid, OrderStatus::Processing, $adminId);
    }

    /** Diproses → dikirim: paket berresi sudah diserahkan ke JNE. */
    public function ship(Order $order, int $adminId): void
    {
        if ($this->shipments->forOrder($order->id)?->awbNumber === null) {
            throw AdminOrderActionRejected::noAwb();
        }

        $this->db->transaction(function () use ($order, $adminId): void {
            $this->move($order, OrderStatus::Processing, OrderStatus::Shipped, $adminId);
            $this->shipments->markShipped($order->id);
        });
    }

    /** Resi dari dashboard JNE bila pembuatan otomatis gagal (AC-06). */
    public function assignAwb(Order $order, string $awbNumber): void
    {
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Processing], true)) {
            throw AdminOrderActionRejected::awbNotAllowed();
        }

        try {
            $this->shipments->assignAwb($order->id, $awbNumber);
        } catch (AwbAssignmentRejected $e) {
            throw new AdminOrderActionRejected($e->getMessage(), $e->field);
        }
    }

    /** Hanya order yang belum dibayar; pembatalan setelah bayar menunggu alur refund. */
    public function cancel(Order $order, int $adminId, string $reason): void
    {
        if (in_array($order->status, [OrderStatus::Paid, OrderStatus::Processing], true)) {
            throw AdminOrderActionRejected::paidCancellation();
        }

        $this->move($order, OrderStatus::PendingPayment, OrderStatus::Cancelled, $adminId, $reason);
    }

    /**
     * Ada komplain dari pembeli: pesanan tidak diselesaikan otomatis sampai CS menyelesaikannya.
     * UPDATE bersyarat agar dua admin tidak menimpa alasan satu sama lain.
     */
    public function holdCompletion(Order $order, int $adminId, string $reason): void
    {
        if ($order->status !== OrderStatus::Delivered) {
            throw AdminOrderActionRejected::holdNotAllowed();
        }

        $held = Order::query()
            ->whereKey($order->id)
            ->where('status', OrderStatus::Delivered->value)
            ->whereNull('completion_held_at')
            ->update(['completion_held_at' => now(), 'completion_hold_reason' => $reason, 'completion_held_by' => $adminId, 'updated_at' => now()]);

        if ($held === 0) {
            throw $order->refresh()->status === OrderStatus::Delivered
                ? AdminOrderActionRejected::alreadyHeld()
                : AdminOrderActionRejected::statusChanged();
        }
    }

    /** Diterima → selesai oleh admin, misalnya setelah komplain beres. */
    public function complete(Order $order, int $adminId): void
    {
        $this->move($order, OrderStatus::Delivered, OrderStatus::Completed, $adminId);
    }

    private function move(Order $order, OrderStatus $from, OrderStatus $to, int $adminId, ?string $reason = null): void
    {
        if ($order->status !== $from) {
            throw AdminOrderActionRejected::statusChanged();
        }

        try {
            $this->machine->transition($order->id, $from, $to, 'admin', $adminId, $reason);
        } catch (InvalidOrderTransition) {
            throw AdminOrderActionRejected::statusChanged();
        }
    }
}
