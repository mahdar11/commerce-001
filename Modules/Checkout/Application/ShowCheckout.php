<?php

declare(strict_types=1);

namespace Modules\Checkout\Application;

use Modules\Cart\Domain\Contracts\CustomerCart;
use Modules\Customer\Domain\Contracts\AddressSnapshot;
use Modules\Customer\Domain\Contracts\CustomerAddresses;
use Modules\Shipping\Domain\Contracts\ShippingLocations;

/**
 * Data halaman checkout (FSD §3 langkah 1–3): isi keranjang, dan buku alamat.
 * Ongkir diminta halaman lewat /api/v1/shipping/quotes setelah alamat dipilih; total final
 * tetap dihitung ulang oleh PlaceOrderFromCart.
 *
 * @phpstan-import-type CartContents from CustomerCart
 *
 * @phpstan-type CheckoutAddress array{id: int, label: string, recipient_name: string, phone: string, address_line: string, location: string, postal_code: string, is_default: bool}
 */
final class ShowCheckout
{
    public function __construct(
        private readonly CustomerCart $carts,
        private readonly CustomerAddresses $addresses,
        private readonly ShippingLocations $locations,
    ) {}

    /**
     * @return array{cart: CartContents, addresses: list<CheckoutAddress>}|null null bila keranjang kosong atau ada baris yang harus diperbaiki dulu
     */
    public function __invoke(int $customerId): ?array
    {
        $cart = $this->carts->contents($customerId);

        if (! $cart['checkout_ready']) {
            return null;
        }

        $addresses = $this->addresses->forCustomer($customerId);
        $labels = $this->locations->labels(array_values(array_unique(array_map(fn (AddressSnapshot $a) => $a->shippingLocationId, $addresses))));

        return [
            'cart' => $cart,
            'addresses' => array_map(fn (AddressSnapshot $address) => [
                'id' => $address->id,
                'label' => $address->label,
                'recipient_name' => $address->recipientName,
                'phone' => $address->phone,
                'address_line' => $address->addressLine,
                'location' => $labels[$address->shippingLocationId] ?? '',
                'postal_code' => $address->postalCode,
                'is_default' => $address->isDefault,
            ], $addresses),
        ];
    }
}
