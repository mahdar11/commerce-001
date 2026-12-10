<?php

declare(strict_types=1);

namespace Modules\Cart\Infrastructure\Queries;

use Modules\Cart\Domain\ValueObjects\CartOwner;
use Modules\Cart\Infrastructure\Models\CartItem;
use Modules\Cart\Infrastructure\Services\CartManager;
use Modules\Catalog\Domain\Contracts\PriceLine;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Inventory\Domain\Contracts\StockAvailability;

/**
 * Isi keranjang dengan harga, stok, dan status terbaru (FSD §3). Dihitung ulang setiap dibuka.
 *
 * Status baris: ok, out_of_stock (stok 0), insufficient_stock (qty > stok), unavailable
 * (varian/produk nonaktif atau dihapus). Hanya baris ok yang masuk subtotal dan checkout.
 *
 * @phpstan-type CartLine array{id: int, variant_id: int, sku: string, product_name: string, product_slug: string, label: string, image_url: string|null, qty: int, unit_price: int, added_unit_price: int, price_changed: bool, line_total: int, available: int, status: string}
 */
final class CartView
{
    public function __construct(
        private readonly CartManager $carts,
        private readonly VariantDirectory $variants,
        private readonly PriceResolver $prices,
        private readonly StockAvailability $stock,
    ) {}

    /**
     * @return array{items: list<CartLine>, subtotal: int, total_weight_g: int, item_count: int, checkout_ready: bool}
     */
    public function for(CartOwner $owner): array
    {
        $cart = $this->carts->find($owner);
        $items = $cart === null ? collect() : CartItem::query()->where('cart_id', $cart->id)->orderBy('id')->get();

        $variantIds = array_values($items->pluck('variant_id')->map(fn ($id) => (int) $id)->all());
        $snapshots = $this->variants->find($variantIds);
        $available = $this->stock->availableFor($variantIds);
        $prices = $this->prices->unitPrices(
            array_values($items
                ->filter(fn (CartItem $item) => ($snapshots[$item->variant_id] ?? null)?->purchasable === true)
                ->map(fn (CartItem $item) => new PriceLine($item->variant_id, $item->qty))
                ->all()),
            $owner->customerId,
        );

        $lines = [];
        $subtotal = 0;
        $weight = 0;
        $count = 0;

        foreach ($items as $item) {
            $snapshot = $snapshots[$item->variant_id] ?? null;
            $stock = $available[$item->variant_id] ?? 0;
            $unit = isset($prices[$item->variant_id]) ? $prices[$item->variant_id]->price->amount : $item->added_unit_price;

            $status = match (true) {
                $snapshot === null || ! $snapshot->purchasable => 'unavailable',
                $stock === 0 => 'out_of_stock',
                $item->qty > $stock => 'insufficient_stock',
                default => 'ok',
            };

            if ($status === 'ok') {
                $subtotal += $unit * $item->qty;
                $weight += $snapshot->weightG * $item->qty;
                $count += $item->qty;
            }

            $lines[] = [
                'id' => $item->id,
                'variant_id' => $item->variant_id,
                'sku' => $snapshot->sku ?? '',
                'product_name' => $snapshot->productName ?? 'Produk tidak tersedia',
                'product_slug' => $snapshot->productSlug ?? '',
                'label' => $snapshot->label ?? '',
                'image_url' => $snapshot?->imageUrl,
                'qty' => $item->qty,
                'unit_price' => $unit,
                'added_unit_price' => $item->added_unit_price,
                'price_changed' => $unit !== $item->added_unit_price,
                'line_total' => $unit * $item->qty,
                'available' => $stock,
                'status' => $status,
            ];
        }

        return [
            'items' => $lines,
            'subtotal' => $subtotal,
            'total_weight_g' => $weight,
            'item_count' => $count,
            'checkout_ready' => $lines !== [] && array_all($lines, fn (array $line) => $line['status'] === 'ok'),
        ];
    }
}
