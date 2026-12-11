<?php

declare(strict_types=1);

namespace Modules\Order\Console;

use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Order\Application\CompletionSchedule;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;
use Modules\Order\Infrastructure\Services\OrderStateMachine;

/**
 * FSD §6 AutoCompleteOrders: order diterima lebih dari N hari tanpa komplain menjadi selesai.
 * Baris order dikunci dan komplain dicek ulang, sehingga komplain yang masuk pada detik yang sama
 * (FileComplaint juga mengunci baris ini) tidak terlewat.
 */
final class AutoCompleteOrders extends Command
{
    protected $signature = 'orders:auto-complete';

    protected $description = 'Selesaikan pesanan yang sudah diterima melewati masa komplain';

    public function handle(OrderStateMachine $machine, CompletionSchedule $schedule, ConnectionInterface $db): int
    {
        $days = $schedule->days();
        $completed = 0;

        Order::query()
            ->where('status', OrderStatus::Delivered->value)
            ->where('delivered_at', '<=', now()->subDays($days))
            ->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('order_complaints')->whereColumn('order_complaints.order_id', 'orders.id'))
            ->orderBy('id')
            ->each(function (Order $order) use ($machine, $db, $days, &$completed): void {
                try {
                    $db->transaction(function () use ($order, $machine, $days, &$completed): void {
                        Order::query()->whereKey($order->id)->lockForUpdate()->first();
                        if (OrderComplaint::query()->where('order_id', $order->id)->exists()) {
                            return;
                        }
                        $machine->transition($order->id, OrderStatus::Delivered, OrderStatus::Completed, 'system', null, "Otomatis {$days} hari setelah diterima");
                        $completed++;
                    });
                } catch (InvalidOrderTransition) {
                    // Admin menyelesaikannya bersamaan: status dari admin yang dipakai.
                }
            });

        $this->info("{$completed} pesanan selesai.");

        return self::SUCCESS;
    }
}
