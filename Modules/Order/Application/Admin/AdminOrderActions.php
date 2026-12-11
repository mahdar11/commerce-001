<?php

declare(strict_types=1);

namespace Modules\Order\Application\Admin;

use Illuminate\Database\ConnectionInterface;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Exceptions\AdminOrderActionRejected;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;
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
     * Diterima → selesai oleh admin. Bila pembeli komplain, catatan penyelesaian wajib dan ikut
     * tersimpan di komplain; pembeli melihatnya di halaman pesanan.
     */
    public function complete(Order $order, int $adminId, ?string $note): void
    {
        $this->db->transaction(function () use ($order, $adminId, $note): void {
            $complaint = OrderComplaint::query()->where('order_id', $order->id)->whereNull('resolved_at')->lockForUpdate()->first();
            if ($complaint !== null) {
                if ($note === null) {
                    throw AdminOrderActionRejected::resolutionRequired();
                }
                $complaint->forceFill(['resolved_at' => now(), 'resolved_by' => $adminId, 'resolution_note' => $note])->save();
            }

            $this->move($order, OrderStatus::Delivered, OrderStatus::Completed, $adminId, $complaint === null ? null : 'Komplain selesai: '.mb_substr((string) $note, 0, 230));
        });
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
