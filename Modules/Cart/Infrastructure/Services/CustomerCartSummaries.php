<?php

declare(strict_types=1);

namespace Modules\Cart\Infrastructure\Services;

use Modules\Cart\Domain\Contracts\CartLine;
use Modules\Cart\Domain\Contracts\CartSummary;
use Modules\Cart\Domain\Contracts\CustomerCart;
use Modules\Cart\Domain\ValueObjects\CartOwner;
use Modules\Cart\Infrastructure\Models\CartItem;
use Modules\Cart\Infrastructure\Queries\CartView;

final class CustomerCartSummaries implements CustomerCart
{
    public function __construct(
        private readonly CartView $view,
        private readonly CartManager $carts,
    ) {}

    public function summary(int $customerId): CartSummary
    {
        $cart = $this->view->for(CartOwner::customer($customerId));

        return new CartSummary($cart['subtotal'], $cart['total_weight_g'], $cart['item_count'], $cart['checkout_ready']);
    }

    public function contents(int $customerId): array
    {
        return $this->view->for(CartOwner::customer($customerId));
    }

    public function lines(int $customerId): array
    {
        return array_map(
            fn (array $line) => new CartLine($line['variant_id'], $line['qty'], $line['status'] === 'ok'),
            $this->view->for(CartOwner::customer($customerId))['items'],
        );
    }

    public function remove(int $customerId, array $variantIds): int
    {
        $cart = $this->carts->find(CartOwner::customer($customerId));

        if ($cart === null) {
            return 0;
        }

        return (int) CartItem::query()->where('cart_id', $cart->id)->whereIn('variant_id', $variantIds)->delete();
    }
}
