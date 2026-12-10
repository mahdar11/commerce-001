<?php

declare(strict_types=1);

namespace Modules\Order\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as Config;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;

/** FSD §6 AutoCompleteOrders: order diterima lebih dari N hari dan tidak ditahan CS menjadi selesai. */
final class AutoCompleteOrders extends Command
{
    protected $signature = 'orders:auto-complete';

    protected $description = 'Selesaikan pesanan yang sudah diterima melewati masa komplain';

    public function handle(OrderStateMachine $machine, Config $config): int
    {
        $days = (int) $config->get('order.auto_complete_days', 3);
        $completed = 0;

        Order::query()
            ->where('status', OrderStatus::Delivered->value)
            ->whereNull('completion_held_at')
            ->where('delivered_at', '<=', now()->subDays($days))
            ->orderBy('id')
            ->each(function (Order $order) use ($machine, $days, &$completed): void {
                try {
                    $machine->transition($order->id, OrderStatus::Delivered, OrderStatus::Completed, 'system', null, "Otomatis {$days} hari setelah diterima");
                    $completed++;
                } catch (InvalidOrderTransition) {
                    // Admin menyelesaikannya bersamaan: status dari admin yang dipakai.
                }
            });

        $this->info("{$completed} pesanan selesai.");

        return self::SUCCESS;
    }
}
