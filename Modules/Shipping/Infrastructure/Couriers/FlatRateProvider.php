<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Couriers;

use Illuminate\Contracts\Config\Repository as Config;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Domain\Contracts\AwbRequest;
use Modules\Shipping\Domain\Contracts\IssuedAwb;
use Modules\Shipping\Domain\Contracts\QuoteRequest;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\ShippingQuote;

/**
 * Tarif tetap per kg untuk mencoba checkout di lokal tanpa akun API JNE (SHIPPING_DRIVER=flat).
 * Bukan tarif sungguhan, karena itu ditolak di production (lihat ShippingServiceProvider).
 */
final class FlatRateProvider implements ShippingProvider
{
    public function __construct(private readonly Config $config) {}

    public function quote(QuoteRequest $request): array
    {
        /** @var array<string, string> $names */
        $names = $this->config->get('shipping.services', []);
        /** @var array<string, array{per_kg: int, etd_from: int, etd_to: int}> $rates */
        $rates = $this->config->get('shipping.flat', []);
        $quotes = [];

        foreach ($rates as $service => $rate) {
            if (isset($names[$service])) {
                $quotes[] = new ShippingQuote(
                    $service, $names[$service], Money::of($rate['per_kg'] * $request->billableKg()), $rate['etd_from'], $rate['etd_to'],
                );
            }
        }

        usort($quotes, fn (ShippingQuote $a, ShippingQuote $b) => $a->cost->amount <=> $b->cost->amount);

        return $quotes;
    }

    public function originCode(): string
    {
        return 'FLAT';
    }

    /** Resi tiruan berawalan DEV agar tidak pernah tertukar dengan resi JNE sungguhan. */
    public function createShipment(AwbRequest $request): IssuedAwb
    {
        $number = 'DEV'.str_pad((string) random_int(0, 999_999_999_999), 12, '0', STR_PAD_LEFT);

        return new IssuedAwb($number, ['driver' => 'flat', 'cnote_no' => $number]);
    }
}
