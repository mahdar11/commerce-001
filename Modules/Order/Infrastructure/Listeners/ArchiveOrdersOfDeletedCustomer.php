<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Listeners;

use Modules\Customer\Domain\Events\CustomerDeleted;
use Modules\Order\Infrastructure\Services\OrderPersonalData;

/** Sinkron, di dalam transaksi penghapusan akun. */
final class ArchiveOrdersOfDeletedCustomer
{
    public function __construct(private readonly OrderPersonalData $orders) {}

    public function handle(CustomerDeleted $event): void
    {
        $this->orders->archiveOrdersOf($event->customerId);
    }
}
