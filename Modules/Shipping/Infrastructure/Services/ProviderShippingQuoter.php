<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Modules\Shipping\Domain\Contracts\QuoteRequest;
use Modules\Shipping\Domain\Contracts\ShippingLocations;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\ShippingQuoter;
use Modules\Shipping\Domain\Contracts\ShippingQuotes;
use Modules\Shipping\Domain\Exceptions\QuoteRejected;

final class ProviderShippingQuoter implements ShippingQuoter
{
    public function __construct(
        private readonly ShippingLocations $locations,
        private readonly ShippingProvider $provider,
        private readonly Config $config,
    ) {}

    public function quote(int $shippingLocationId, int $itemsWeightG): ShippingQuotes
    {
        $location = $this->locations->find($shippingLocationId) ?? throw QuoteRejected::unknownAddress();
        $weight = $itemsWeightG + (int) $this->config->get('shipping.packing_weight_g');

        return new ShippingQuotes(
            $this->provider->quote(new QuoteRequest($location->jneDestinationCode, $weight)),
            $weight,
            $this->provider->originCode(),
            $location->jneDestinationCode,
        );
    }
}
