<?php

declare(strict_types=1);

namespace Modules\Order\Application;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository as Config;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;

/**
 * Masa komplain (FSD §6): sejak pesanan diterima sampai order.auto_complete_days kemudian. Sampai
 * batas itu pembeli boleh komplain; lewat dari itu pesanan tanpa komplain diselesaikan scheduler.
 */
final class CompletionSchedule
{
    public function __construct(private readonly Config $config) {}

    public function days(): int
    {
        return max(1, (int) $this->config->get('order.auto_complete_days', 3));
    }

    /** Batas komplain sekaligus waktu selesai otomatis; null bila pesanan tidak sedang berstatus Diterima. */
    public function deadline(Order $order): ?CarbonImmutable
    {
        if ($order->status !== OrderStatus::Delivered || $order->delivered_at === null) {
            return null;
        }

        return $order->delivered_at->toImmutable()->addDays($this->days());
    }
}
