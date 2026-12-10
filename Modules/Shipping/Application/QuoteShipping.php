<?php

declare(strict_types=1);

namespace Modules\Shipping\Application;

use Modules\Cart\Domain\Contracts\CustomerCart;
use Modules\Customer\Domain\Contracts\CustomerAddresses;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\ShippingQuoter;
use Modules\Shipping\Domain\Contracts\ShippingQuotes;
use Modules\Shipping\Domain\Exceptions\QuoteRejected;

/**
 * Ongkir keranjang pembeli ke salah satu alamatnya (FSD §4, §6). Tujuan dan berat selalu dari
 * server: kode JNE dari kecamatan alamat, berat dari baris keranjang yang bisa dibeli + packing.
 */
final class QuoteShipping
{
    public function __construct(
        private readonly CustomerAddresses $addresses,
        private readonly CustomerCart $cart,
        private readonly ShippingQuoter $quoter,
    ) {}

    /**
     * @throws QuoteRejected
     * @throws ShippingUnavailable
     */
    public function __invoke(int $customerId, int $addressId): ShippingQuotes
    {
        $address = $this->addresses->find($customerId, $addressId) ?? throw QuoteRejected::unknownAddress();
        $cart = $this->cart->summary($customerId);

        if ($cart->isEmpty()) {
            throw QuoteRejected::emptyCart();
        }

        return $this->quoter->quote($address->shippingLocationId, $cart->weightG);
    }
}
