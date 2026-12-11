<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Order\Application\OrderRetention;
use Modules\Order\Domain\Events\OrderPersonalDataErased;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;
use Modules\Payment\Domain\Contracts\PaymentReceipts;

/**
 * Pesanan milik akun yang dihapus (NFR-10, UU PDP): diarsipkan selama masa simpan pembukuan, lalu
 * data pribadinya dihapus permanen. Barang, angka, dan status tetap ada untuk laporan.
 */
final class OrderPersonalData
{
    private const ERASED = 'Data dihapus';

    public function __construct(
        private readonly OrderRetention $retention,
        private readonly PaymentReceipts $receipts,
    ) {}

    /** Pesanan yang tidak pernah dibayar tidak masuk pembukuan, jadi datanya langsung dihapus. */
    public function archiveOrdersOf(int $customerId): void
    {
        Order::query()->where('customer_id', $customerId)->whereNull('archived_at')->update(['archived_at' => now()]);

        Order::query()->where('customer_id', $customerId)->whereNull('paid_at')->whereNull('personal_data_erased_at')
            ->eachById(function (Order $order): void {
                if ($this->receipts->paidFor($order->id) === null) {
                    $this->erase($order->id);
                }
            });
    }

    /** @return int jumlah pesanan yang data pribadinya dihapus */
    public function eraseExpired(): int
    {
        $erased = 0;
        $cutoff = $this->retention->expiredBefore();

        // Tahun buku mengikuti tanggal bayar, atau tanggal pesan bila pembayarannya tidak mengubah status.
        Order::query()
            ->whereNotNull('archived_at')
            ->whereNull('personal_data_erased_at')
            ->where(fn (Builder $q) => $q
                ->where('paid_at', '<', $cutoff)
                ->orWhere(fn (Builder $unpaid) => $unpaid->whereNull('paid_at')->where('created_at', '<', $cutoff)))
            ->eachById(function (Order $order) use (&$erased): void {
                $this->erase($order->id);
                $erased++;
            });

        return $erased;
    }

    private function erase(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $order->forceFill([
                'shipping_address' => [...array_fill_keys(array_keys($order->shipping_address), ''), 'recipient_name' => self::ERASED],
                'notes' => null,
                'cancel_reason' => null,
                'personal_data_erased_at' => now(),
            ])->save();

            OrderComplaint::query()->where('order_id', $orderId)->update(['description' => self::ERASED, 'resolution_note' => null]);
            // Riwayat status append-only (ERD); hanya teks bebasnya yang dihapus, lewat query langsung.
            DB::table('order_status_histories')->where('order_id', $orderId)->update(['reason' => null]);

            event(new OrderPersonalDataErased($orderId));
        });
    }
}
