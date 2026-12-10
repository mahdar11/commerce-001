<?php

declare(strict_types=1);

namespace Modules\Shipping\Application;

use Illuminate\Contracts\Config\Repository as Config;
use Modules\Cart\Domain\Contracts\CustomerCart;
use Modules\Customer\Domain\Contracts\CustomerAddresses;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\QuoteRequest;
use Modules\Shipping\Domain\Contracts\ShippingLocations;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\ShippingQuote;
use Modules\Shipping\Domain\Exceptions\QuoteRejected;

/**
 * Ongkir keranjang pembeli ke salah satu alamatnya (FSD §4, §6). Tujuan dan berat selalu dari
 * server: kode JNE dari kecamatan alamat, berat dari baris keranjang yang bisa dibeli + packing.
 */
final class QuoteShipping
{
    public function __construct(
        private readonly CustomerAddresses $addresses,
        private readonly ShippingLocations $locations,
        private readonly CustomerCart $cart,
        private readonly ShippingProvider $provider,
        private readonly Config $config,
    ) {}

    /**
     * @return array{quotes: list<ShippingQuote>, weight_g: int}
     *
     * @throws QuoteRejected
     * @throws ShippingUnavailable
     */
    public function __invoke(int $customerId, int $addressId): array
    {
        $address = $this->addresses->find($customerId, $addressId);
        $location = $address === null ? null : $this->locations->find($address->shippingLocationId);

        if ($location === null) {
            throw QuoteRejected::unknownAddress();
        }

        $cart = $this->cart->summary($customerId);

        if ($cart->isEmpty()) {
            throw QuoteRejected::emptyCart();
        }

        $weight = $cart->weightG + (int) $this->config->get('shipping.packing_weight_g');

        return [
            'quotes' => $this->provider->quote(new QuoteRequest($location->jneDestinationCode, $weight)),
            'weight_g' => $weight,
        ];
    }
}
