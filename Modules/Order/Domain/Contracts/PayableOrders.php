<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

/** Kontrak untuk modul Payment. Order orang lain sama dengan tidak ada (AC-08). */
interface PayableOrders
{
    public function find(int $orderId): ?PayableOrder;

    public function findForCustomer(int $customerId, string $ulid): ?PayableOrder;
}
