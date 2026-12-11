<?php

declare(strict_types=1);

namespace Modules\Cart\Infrastructure\Listeners;

use Modules\Cart\Infrastructure\Models\Cart;
use Modules\Customer\Domain\Events\CustomerDeleted;

/** Sinkron, di dalam transaksi penghapusan akun; isi keranjang ikut terhapus (cascade). */
final class DeleteCartOfDeletedCustomer
{
    public function handle(CustomerDeleted $event): void
    {
        Cart::query()->where('customer_id', $event->customerId)->delete();
    }
}
