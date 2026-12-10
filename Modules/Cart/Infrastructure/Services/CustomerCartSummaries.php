<?php

declare(strict_types=1);

namespace Modules\Cart\Infrastructure\Services;

use Modules\Cart\Domain\Contracts\CartSummary;
use Modules\Cart\Domain\Contracts\CustomerCart;
use Modules\Cart\Domain\ValueObjects\CartOwner;
use Modules\Cart\Infrastructure\Queries\CartView;

final class CustomerCartSummaries implements CustomerCart
{
    public function __construct(private readonly CartView $view) {}

    public function summary(int $customerId): CartSummary
    {
        $cart = $this->view->for(CartOwner::customer($customerId));

        return new CartSummary($cart['subtotal'], $cart['total_weight_g'], $cart['item_count'], $cart['checkout_ready']);
    }
}
