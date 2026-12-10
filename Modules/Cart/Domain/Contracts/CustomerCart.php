<?php

declare(strict_types=1);

namespace Modules\Cart\Domain\Contracts;

/** Keranjang milik pembeli yang login, untuk modul Shipping dan Checkout. */
interface CustomerCart
{
    public function summary(int $customerId): CartSummary;
}
