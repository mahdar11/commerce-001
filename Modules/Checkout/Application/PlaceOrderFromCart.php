<?php

declare(strict_types=1);

namespace Modules\Checkout\Application;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Facades\DB;
use Modules\Cart\Domain\Contracts\CartLine;
use Modules\Cart\Domain\Contracts\CustomerCart;
use Modules\Catalog\Domain\Contracts\PriceLine;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Checkout\Domain\Exceptions\CheckoutRejected;
use Modules\Customer\Domain\Contracts\CustomerAddresses;
use Modules\Inventory\Domain\Contracts\Exceptions\InsufficientStock;
use Modules\Inventory\Domain\Contracts\ReservesStock;
use Modules\Inventory\Domain\Contracts\StockLine;
use Modules\Order\Domain\Contracts\NewOrder;
use Modules\Order\Domain\Contracts\NewOrderLine;
use Modules\Order\Domain\Contracts\PlacesOrders;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentNotAllowed;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentUnavailable;
use Modules\Payment\Domain\Contracts\StartsPayments;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\Shipments;
use Modules\Shipping\Domain\Contracts\ShippingLocations;
use Modules\Shipping\Domain\Contracts\ShippingQuoter;

/**
 * Keranjang → order pending_payment (FSD §3, §4). Semua angka dihitung ulang di server: harga dari
 * PriceResolver, ongkir dari kurir. Order, reservasi stok, dan snapshot pengiriman dalam satu
 * transaksi: satu gagal, semua batal (AC-01).
 *
 * @phpstan-type CheckoutResult array{ulid: string, number: string, status: string, subtotal: int, discount_total: int, shipping_cost: int, insurance_cost: int, grand_total: int, payment_expires_at: string, payment_url: string|null, payment_error: string|null}
 */
final class PlaceOrderFromCart
{
    public function __construct(
        private readonly CustomerCart $cart,
        private readonly CustomerAddresses $addresses,
        private readonly ShippingLocations $locations,
        private readonly VariantDirectory $variants,
        private readonly PriceResolver $prices,
        private readonly ShippingQuoter $quoter,
        private readonly PlacesOrders $orders,
        private readonly ReservesStock $stock,
        private readonly Shipments $shipments,
        private readonly StartsPayments $payments,
        private readonly Config $config,
    ) {}

    /**
     * @return CheckoutResult
     *
     * @throws CheckoutRejected
     * @throws ShippingUnavailable
     */
    public function __invoke(int $customerId, int $addressId, string $service, ?string $notes, ?int $expectedTotal): array
    {
        $address = $this->addresses->find($customerId, $addressId) ?? throw CheckoutRejected::unknownAddress();
        $location = $this->locations->find($address->shippingLocationId) ?? throw CheckoutRejected::unknownAddress();

        $lines = $this->buyableLines($customerId);
        $orderLines = $this->price($customerId, $lines);
        $itemsWeight = array_sum(array_map(fn (NewOrderLine $line) => $line->weightG * $line->qty, $orderLines));

        // Di luar transaksi DB: memanggil API kurir.
        $quotes = $this->quoter->quote($address->shippingLocationId, $itemsWeight);
        $chosen = $quotes->find($service) ?? throw CheckoutRejected::serviceUnavailable();

        $expiresAt = now()->addMinutes((int) $this->config->get('checkout.payment_ttl_minutes'));
        $order = new NewOrder(
            customerId: $customerId,
            lines: $orderLines,
            shippingCost: $chosen->cost,
            discountTotal: Money::of(0),
            insuranceCost: Money::of(0),
            shippingAddress: [
                'recipient_name' => $address->recipientName,
                'phone' => $address->phone,
                'address_line' => $address->addressLine,
                'district' => $location->district,
                'city' => $location->city,
                'province' => $location->province,
                'postal_code' => $address->postalCode,
                'shipping_location_id' => $location->id,
            ],
            notes: $notes,
            paymentExpiresAt: $expiresAt,
        );

        if ($expectedTotal !== null && $expectedTotal !== $order->grandTotal()->amount) {
            throw CheckoutRejected::totalChanged($order->grandTotal());
        }

        $placed = DB::transaction(function () use ($order, $lines, $expiresAt, $quotes, $chosen, $customerId, $orderLines) {
            $placed = $this->orders->place($order);

            try {
                $this->stock->reserve(
                    $placed->id,
                    array_map(fn (CartLine $line) => new StockLine($line->variantId, $line->qty), $lines),
                    $expiresAt->copy()->addMinutes((int) $this->config->get('checkout.reservation_grace_minutes')),
                );
            } catch (InsufficientStock $e) {
                $name = array_values(array_filter($orderLines, fn (NewOrderLine $line) => $line->variantId === $e->variantId))[0]->productName ?? 'barang';

                throw CheckoutRejected::insufficientStock($name);
            }

            $this->shipments->open($placed->id, $quotes, $chosen);
            $this->cart->remove($customerId, array_map(fn (CartLine $line) => $line->variantId, $lines));

            return $placed;
        });

        // Setelah commit: order tetap ada walau Xendit gagal; pembeli bisa meminta link lagi dari halaman pesanan.
        try {
            $link = $this->payments->linkFor($placed->id);
            [$paymentUrl, $paymentError] = [$link->url, null];
        } catch (PaymentUnavailable|PaymentNotAllowed $e) {
            [$paymentUrl, $paymentError] = [null, PaymentUnavailable::gateway()->getMessage()];
        }

        return [
            'ulid' => $placed->ulid,
            'number' => $placed->number,
            'status' => 'pending_payment',
            'subtotal' => $order->subtotal()->amount,
            'discount_total' => $order->discountTotal->amount,
            'shipping_cost' => $order->shippingCost->amount,
            'insurance_cost' => $order->insuranceCost->amount,
            'grand_total' => $placed->grandTotal->amount,
            'payment_expires_at' => $expiresAt->toIso8601String(),
            'payment_url' => $paymentUrl,
            'payment_error' => $paymentError,
        ];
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
