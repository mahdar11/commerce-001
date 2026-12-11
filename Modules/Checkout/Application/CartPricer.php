<?php

declare(strict_types=1);

namespace Modules\Checkout\Application;

use Modules\Cart\Domain\Contracts\CartLine;
use Modules\Cart\Domain\Contracts\CustomerCart;
use Modules\Catalog\Domain\Contracts\PriceLine;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Checkout\Domain\Exceptions\CheckoutRejected;
use Modules\Order\Domain\Contracts\NewOrderLine;

/** Menghitung ulang harga keranjang di server (aturan 2 di CLAUDE.md). */
final class CartPricer
{
    public function __construct(
        private readonly CustomerCart $cart,
        private readonly VariantDirectory $variants,
        private readonly PriceResolver $prices,
    ) {}

    /** @throws CheckoutRejected */
    public function forCustomer(int $customerId): PricedCart
    {
        $lines = $this->buyableLines($customerId);

        return new PricedCart($lines, $this->price($customerId, $lines));
    }

    /**
     * Baris yang stoknya habis/kurang atau tidak dijual lagi tetap di keranjang, tidak ikut dipesan.
     *
     * @return non-empty-list<CartLine>
     */
    private function buyableLines(int $customerId): array
    {
        $all = $this->cart->lines($customerId);

        if ($all === []) {
            throw CheckoutRejected::emptyCart();
        }

        $buyable = array_values(array_filter($all, fn (CartLine $line) => $line->buyable));

        return $buyable !== [] ? $buyable : throw CheckoutRejected::soldOut();
    }

    /**
     * @param  non-empty-list<CartLine>  $lines
     * @return non-empty-list<NewOrderLine>
     */
    private function price(int $customerId, array $lines): array
    {
        $variantIds = array_map(fn (CartLine $line) => $line->variantId, $lines);
        $snapshots = $this->variants->find($variantIds);
        $prices = $this->prices->unitPrices(array_map(fn (CartLine $line) => new PriceLine($line->variantId, $line->qty), $lines), $customerId);

        return array_map(function (CartLine $line) use ($snapshots, $prices): NewOrderLine {
            $snapshot = $snapshots[$line->variantId] ?? null;
            $price = $prices[$line->variantId] ?? null;

            if ($snapshot === null || ! $snapshot->purchasable || $price === null) {
                throw CheckoutRejected::cartChanged();
            }

            return new NewOrderLine(
                $line->variantId, $snapshot->productName, $snapshot->label, $snapshot->sku,
                $price->price, $price->priceGroup, $line->qty, $snapshot->weightG,
            );
        }, $lines);
    }
}
