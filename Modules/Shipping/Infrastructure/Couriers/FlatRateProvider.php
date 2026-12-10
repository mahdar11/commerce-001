<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Couriers;

use DateTimeImmutable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Carbon;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Domain\Contracts\AwbRequest;
use Modules\Shipping\Domain\Contracts\IssuedAwb;
use Modules\Shipping\Domain\Contracts\QuoteRequest;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\ShippingQuote;
use Modules\Shipping\Domain\Contracts\TrackingEvent;
use Modules\Shipping\Domain\Contracts\TrackingResult;

/**
 * Tarif tetap per kg untuk mencoba checkout di lokal tanpa akun API JNE (SHIPPING_DRIVER=flat).
 * Bukan tarif sungguhan, karena itu ditolak di production (lihat ShippingServiceProvider).
 */
final class FlatRateProvider implements ShippingProvider
{
    /** [menit setelah diserahkan, kode, keterangan, lokasi]; langkah terakhir = diterima. */
    private const SIMULATED_TRACKING = [
        [0, 'RC1', 'Paket diterima agen JNE (simulasi)', 'Gudang toko'],
        [2, 'IP3', 'Paket dibawa kurir ke alamat penerima (simulasi)', 'Kota tujuan'],
        [5, 'D01', 'Paket diterima penerima (simulasi)', 'Kota tujuan'],
    ];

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

    /**
     * Simulasi tracking untuk development: paket "berjalan" dalam hitungan menit sejak diserahkan,
     * agar alur dikirim → diterima bisa dicoba tanpa akun JNE.
     */
    public function track(string $awbNumber, DateTimeImmutable $shippedAt): TrackingResult
    {
        $now = Carbon::now()->toDateTimeImmutable();
        $events = [];

        foreach (self::SIMULATED_TRACKING as [$minutes, $code, $description, $location]) {
            $at = $shippedAt->modify("+{$minutes} minutes");
            if ($at <= $now) {
                $events[] = new TrackingEvent($at, $description, $code, $location, ['driver' => 'flat']);
            }
        }

        $last = $events === [] ? null : $events[array_key_last($events)];

        return match (true) {
            $last === null => TrackingResult::unknown(),
            count($events) === count(self::SIMULATED_TRACKING) => new TrackingResult(TrackingResult::DELIVERED, $events, $last->occurredAt, $last->description),
            default => new TrackingResult(TrackingResult::IN_TRANSIT, $events, null, $last->description),
        };
    }
}
