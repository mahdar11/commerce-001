<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Listeners;

use Illuminate\Contracts\Bus\Dispatcher;
use Modules\Order\Domain\Events\OrderPaid;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

/** Resi dibuat di queue, bukan di request callback (aturan 5 di CLAUDE.md). */
final class QueueAwbWhenOrderPaid
{
    public function __construct(private readonly Dispatcher $bus) {}

    public function handle(OrderPaid $event): void
    {
        $this->bus->dispatch(new CreateJneAwbJob($event->orderId));
    }
}
