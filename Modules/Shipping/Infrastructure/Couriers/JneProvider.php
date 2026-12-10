<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Couriers;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\RequestException;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\QuoteRequest;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\ShippingQuote;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Tarif JNE lewat pricedev (FSD §6). Nama field mengikuti dokumentasi publik; cocokkan dengan
 * dokumen resmi dari JNE saat onboarding. `price` diperlakukan sebagai total untuk berat yang dikirim.
 *
 * @phpstan-type TariffRow array{service: string, price: int, etd_from: int|null, etd_to: int|null}
 */
final class JneProvider implements ShippingProvider
{
    private const PRICEDEV = '/tracing/api/pricedev';

    /** Jeda sebelum percobaan ke-2 dan ke-3 (ms). */
    private const RETRY_BACKOFF_MS = [200, 500];

    public function __construct(
        private readonly Config $config,
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly LoggerInterface $log,
    ) {}

    public function quote(QuoteRequest $request): array
    {
        $jne = $this->credentials();
        $kg = $request->billableKg();
        $key = "jne:tariff:{$jne['origin_code']}:{$request->destinationCode}:{$kg}";

        /** @var list<TariffRow>|null $rows */
        $rows = $this->cache->get($key);

        if (! is_array($rows)) {
            $rows = $this->fetch($jne, $request->destinationCode, $kg);

            // Tarif kosong tidak di-cache: bisa jadi rute baru dibuka atau JNE sedang bermasalah.
            if ($rows !== []) {
                $this->cache->put($key, $rows, now()->addHours((int) $this->config->get('shipping.tariff_cache_hours')));
            }
        }

        return $this->toQuotes($rows);
    }

    public function originCode(): string
    {
        return $this->credentials()['origin_code'];
    }

    /**
     * @param  array{base_url: string, username: string, api_key: string, origin_code: string}  $jne
     * @return list<TariffRow>
     */
    private function fetch(array $jne, string $destination, int $kg): array
    {
        $context = ['destination' => $destination, 'kg' => $kg];

        try {
            $response = $this->http->baseUrl($jne['base_url'])
                ->asForm()
                ->acceptJson()
                ->timeout((int) $this->config->get('services.jne.timeout', 5))
                ->retry(self::RETRY_BACKOFF_MS, when: fn (Throwable $e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()))
                ->post(self::PRICEDEV, [
                    'username' => $jne['username'],
                    'api_key' => $jne['api_key'],
                    'from' => $jne['origin_code'],
                    'thru' => $destination,
                    'weight' => $kg,
                ]);
        } catch (ConnectionException|RequestException $e) {
            // Jangan log pesan exception/body request: berisi api_key.
            $this->log->warning('JNE pricedev gagal', [...$context, 'reason' => $e::class,
                'status' => $e instanceof RequestException ? $e->response->status() : null]);

            throw ShippingUnavailable::tariff();
        }

        $body = $response->json();

        if (! is_array($body)) {
            $this->log->warning('JNE pricedev gagal', [...$context, 'reason' => 'respons bukan JSON', 'status' => $response->status()]);

            throw ShippingUnavailable::tariff();
        }

        // Rute tanpa tarif dijawab {"error": "Price Not Found.", "status": false}.
        $prices = $body['price'] ?? [];

        return is_array($prices) ? $this->parse($prices) : [];
    }

    /**
     * @param  array<mixed>  $prices
     * @return list<TariffRow>
     */
    private function parse(array $prices): array
    {
        $rows = [];

        foreach ($prices as $row) {
            if (! is_array($row)) {
                continue;
            }

            $service = strtoupper(trim((string) ($row['service_display'] ?? '')));
            $price = $this->wholeNumber($row['price'] ?? null);

            if ($service === '' || $price === null || $price <= 0) {
                continue;
            }

            $rows[] = [
                'service' => $service,
                'price' => $price,
                'etd_from' => $this->wholeNumber($row['etd_from'] ?? null),
                'etd_to' => $this->wholeNumber($row['etd_thru'] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<TariffRow>  $rows
     * @return list<ShippingQuote>
     */
    private function toQuotes(array $rows): array
    {
        /** @var array<string, string> $names */
        $names = $this->config->get('shipping.services', []);
        $quotes = [];

        foreach ($rows as $row) {
            if (isset($names[$row['service']]) && ! isset($quotes[$row['service']])) {
                $quotes[$row['service']] = new ShippingQuote(
                    $row['service'], $names[$row['service']], Money::of($row['price']), $row['etd_from'], $row['etd_to'],
                );
            }
        }

        usort($quotes, fn (ShippingQuote $a, ShippingQuote $b) => $a->cost->amount <=> $b->cost->amount);

        return $quotes;
    }

    private function wholeNumber(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && ctype_digit(trim($value)) ? (int) trim($value) : null;
    }

    /**
     * @return array{base_url: string, username: string, api_key: string, origin_code: string}
     */
    private function credentials(): array
    {
        $jne = [];

        foreach (['base_url', 'username', 'api_key', 'origin_code'] as $key) {
            $value = $this->config->get("services.jne.{$key}");

            if (! is_string($value) || trim($value) === '') {
                $this->log->warning('JNE belum dikonfigurasi', ['missing' => $key]);

                throw ShippingUnavailable::tariff();
            }

            $jne[$key] = trim($value);
        }

        return $jne;
    }
}
