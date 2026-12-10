<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Couriers;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\RequestException;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Domain\Contracts\AwbRequest;
use Modules\Shipping\Domain\Contracts\Exceptions\AwbRejected;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\IssuedAwb;
use Modules\Shipping\Domain\Contracts\QuoteRequest;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\ShippingQuote;
use Modules\Shipping\Domain\Contracts\TrackingEvent;
use Modules\Shipping\Domain\Contracts\TrackingResult;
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

    private const GENERATECNOTE = '/tracing/api/generatecnote';

    private const TRACKING = '/tracing/api/list/v1/cnote/';

    /** Waktu di respons tracking JNE tanpa zona waktu: dianggap WIB. */
    private const JNE_TIMEZONE = 'Asia/Jakarta';

    /** Format tanggal yang pernah terlihat di dokumentasi publik; cocokkan dengan dokumen resmi JNE. */
    private const JNE_DATE_FORMATS = ['d-m-Y H:i', 'd-m-Y H:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\\TH:i:s.v', 'Y-m-d\\TH:i:s'];

    /** Panjang maksimal field teks generatecnote (dokumentasi publik; cocokkan dengan dokumen resmi JNE). */
    private const MAX_NAME = 30;

    private const MAX_ADDRESS_LINE = 30;

    private const MAX_CITY = 20;

    private const MAX_PHONE = 15;

    private const MAX_GOODS_DESC = 60;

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

    public function createShipment(AwbRequest $request): IssuedAwb
    {
        $jne = $this->awbCredentials();
        $shipper = $this->shipper();
        // Baris ketiga penerima untuk kecamatan, agar kurir selalu melihatnya.
        [$receiver1, $receiver2] = $this->addressLines($request->receiverAddress, 2);
        $receiver3 = $this->clip($request->receiverDistrict, self::MAX_ADDRESS_LINE);
        [$shipper1, $shipper2, $shipper3] = $this->addressLines($shipper['address'], 3);
        $context = ['order' => $request->orderNumber, 'destination' => $request->destinationCode, 'service' => $request->service];

        try {
            // Tanpa retry di sini: job yang mengulang dengan backoff (FSD §6), agar satu kegagalan
            // tidak memicu beberapa resi sekaligus.
            $response = $this->http->baseUrl($jne['base_url'])
                ->asForm()
                ->acceptJson()
                ->timeout((int) $this->config->get('services.jne.timeout', 5))
                ->post(self::GENERATECNOTE, [
                    'username' => $jne['username'],
                    'api_key' => $jne['api_key'],
                    'OLSHOP_BRANCH' => $jne['branch'],
                    'OLSHOP_CUST' => $jne['cust_no'],
                    'OLSHOP_ORDERID' => $request->orderNumber,
                    'OLSHOP_SHIPPER_NAME' => $this->clip($shipper['name'], self::MAX_NAME),
                    'OLSHOP_SHIPPER_ADDR1' => $shipper1,
                    'OLSHOP_SHIPPER_ADDR2' => $shipper2,
                    'OLSHOP_SHIPPER_ADDR3' => $shipper3,
                    'OLSHOP_SHIPPER_CITY' => $this->clip($shipper['city'], self::MAX_CITY),
                    'OLSHOP_SHIPPER_ZIP' => $shipper['zip'],
                    'OLSHOP_SHIPPER_PHONE' => $this->clip($shipper['phone'], self::MAX_PHONE),
                    'OLSHOP_RECEIVER_NAME' => $this->clip($request->receiverName, self::MAX_NAME),
                    'OLSHOP_RECEIVER_ADDR1' => $receiver1,
                    'OLSHOP_RECEIVER_ADDR2' => $receiver2,
                    'OLSHOP_RECEIVER_ADDR3' => $receiver3,
                    'OLSHOP_RECEIVER_CITY' => $this->clip($request->receiverCity, self::MAX_CITY),
                    'OLSHOP_RECEIVER_ZIP' => $request->receiverZip,
                    'OLSHOP_RECEIVER_PHONE' => $this->clip($request->receiverPhone, self::MAX_PHONE),
                    'OLSHOP_QTY' => $request->qty,
                    'OLSHOP_WEIGHT' => $request->billableKg(),
                    'OLSHOP_GOODSDESC' => $this->clip((string) $this->config->get('shipping.goods_description'), self::MAX_GOODS_DESC),
                    'OLSHOP_GOODSVALUE' => $request->goodsValue->amount,
                    'OLSHOP_GOODSTYPE' => 2,
                    'OLSHOP_INST' => '',
                    'OLSHOP_INS_FLAG' => $request->insured ? 'Y' : 'N',
                    'OLSHOP_ORIG' => $request->originCode,
                    'OLSHOP_DEST' => $request->destinationCode,
                    'OLSHOP_SERVICE' => $request->service,
                    'OLSHOP_COD_FLAG' => 'N',
                    'OLSHOP_COD_AMOUNT' => 0,
                ])
                ->throw();
        } catch (RequestException $e) {
            // Jangan log pesan exception/body request: berisi api_key dan data pribadi penerima.
            $this->log->warning('JNE generatecnote gagal', [...$context, 'reason' => $e::class, 'status' => $e->response->status()]);
            // 4xx (kredensial, format) tidak akan pulih dengan mengulang; 5xx boleh dicoba lagi.
            throw $e->response->clientError() ? AwbRejected::because("HTTP {$e->response->status()}") : ShippingUnavailable::awb();
        } catch (ConnectionException $e) {
            $this->log->warning('JNE generatecnote gagal', [...$context, 'reason' => $e::class, 'status' => null]);
            throw ShippingUnavailable::awb();
        }

        $body = $response->json();
        $detail = is_array($body) && is_array($body['detail'] ?? null) ? ($body['detail'][0] ?? null) : null;

        if (! is_array($detail)) {
            $this->log->warning('JNE generatecnote gagal', [...$context, 'reason' => 'respons tidak dikenal', 'status' => $response->status()]);
            throw ShippingUnavailable::awb();
        }

        $number = trim((string) ($detail['cnote_no'] ?? ''));
        if (strtolower((string) ($detail['status'] ?? '')) !== 'sukses' || $number === '') {
            $reason = (string) ($detail['reason'] ?? $detail['status'] ?? '');
            $this->log->warning('JNE generatecnote ditolak', [...$context, 'reason' => mb_substr($reason, 0, 200)]);
            throw AwbRejected::because($reason);
        }

        return new IssuedAwb($number, $body);
    }

    public function track(string $awbNumber, DateTimeImmutable $shippedAt): TrackingResult
    {
        try {
            $jne = $this->credentials();
        } catch (ShippingUnavailable) {
            throw ShippingUnavailable::tracking();
        }
        $context = ['awb' => $awbNumber];

        try {
            $response = $this->http->baseUrl($jne['base_url'])
                ->asForm()
                ->acceptJson()
                ->timeout((int) $this->config->get('services.jne.timeout', 5))
                ->post(self::TRACKING.rawurlencode($awbNumber), ['username' => $jne['username'], 'api_key' => $jne['api_key']]);
        } catch (ConnectionException $e) {
            $this->log->warning('JNE tracking gagal', [...$context, 'reason' => $e::class]);
            throw ShippingUnavailable::tracking();
        }

        // Resi baru biasanya belum dikenal JNE sampai paket dipindai di agen.
        if ($response->status() === 404) {
            return TrackingResult::unknown();
        }
        $body = $response->json();
        if ($response->failed() || ! is_array($body)) {
            $this->log->warning('JNE tracking gagal', [...$context, 'status' => $response->status()]);
            throw ShippingUnavailable::tracking();
        }

        return $this->trackingResult($body, $context);
    }

    /**
     * Pemetaan status (FSD §6): pod_status DELIVERED → diterima; retur/gagal → gagal kirim;
     * ada riwayat → dalam perjalanan. Nama field mengikuti dokumentasi publik JNE.
     *
     * @param  array<mixed>  $body
     * @param  array<string, string>  $context
     */
    private function trackingResult(array $body, array $context): TrackingResult
    {
        $events = [];
        foreach (is_array($body['history'] ?? null) ? $body['history'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $at = $this->jneTime($row['date'] ?? null);
            $description = trim((string) (is_scalar($row['desc'] ?? null) ? $row['desc'] : ''));
            if ($at === null || $description === '') {
                $this->log->warning('JNE tracking: baris riwayat tidak dikenal', $context);

                continue;
            }
            $code = is_scalar($row['code'] ?? null) ? mb_substr(trim((string) $row['code']), 0, 16) : null;
            $events[] = new TrackingEvent($at, mb_substr($description, 0, 255), $code === '' ? null : $code, null, $row);
        }
        usort($events, fn (TrackingEvent $a, TrackingEvent $b) => $a->occurredAt <=> $b->occurredAt);

        $cnote = is_array($body['cnote'] ?? null) ? $body['cnote'] : [];
        $pod = strtoupper(trim((string) (is_scalar($cnote['pod_status'] ?? null) ? $cnote['pod_status'] : '')));
        $last = $events === [] ? null : $events[array_key_last($events)];
        $lastStatus = trim((string) (is_scalar($cnote['last_status'] ?? null) ? $cnote['last_status'] : '')) ?: $last?->description;

        return match (true) {
            str_contains($pod, 'RETUR') || str_contains($pod, 'UNDELIVER') || str_contains($pod, 'FAIL') => new TrackingResult(TrackingResult::FAILED, $events, null, $lastStatus, $body),
            str_starts_with($pod, 'DELIVERED') => new TrackingResult(
                TrackingResult::DELIVERED, $events, $this->jneTime($cnote['cnote_pod_date'] ?? null) ?? $last?->occurredAt, $lastStatus, $body,
            ),
            $events !== [] => new TrackingResult(TrackingResult::IN_TRANSIT, $events, null, $lastStatus, $body),
            default => TrackingResult::unknown(),
        };
    }

    /** Waktu WIB dari JNE, dikembalikan dalam UTC. */
    private function jneTime(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $zone = new DateTimeZone(self::JNE_TIMEZONE);
        foreach (self::JNE_DATE_FORMATS as $format) {
            $at = DateTimeImmutable::createFromFormat('!'.$format, trim($value), $zone);
            if ($at !== false && DateTimeImmutable::getLastErrors() === false) {
                return $at->setTimezone(new DateTimeZone('UTC'));
            }
        }

        return null;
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
     * Alamat dipecah per kata ke $count baris JNE; sisa yang tidak muat dipotong di baris terakhir.
     *
     * @return list<string>
     */
    private function addressLines(string $address, int $count): array
    {
        $lines = array_fill(0, $count, '');
        $index = 0;

        foreach (preg_split('/\s+/', trim($address)) ?: [] as $word) {
            $candidate = $lines[$index] === '' ? $word : "{$lines[$index]} {$word}";
            if (mb_strlen($candidate) > self::MAX_ADDRESS_LINE && $lines[$index] !== '' && $index < $count - 1) {
                $candidate = $word;
                $index++;
            }
            $lines[$index] = $candidate;
        }

        return array_values(array_map(fn (string $line) => $this->clip($line, self::MAX_ADDRESS_LINE), $lines));
    }

    private function clip(string $value, int $max): string
    {
        return mb_substr(trim($value), 0, $max);
    }

    /**
     * @return array{base_url: string, username: string, api_key: string, branch: string, cust_no: string}
     */
    private function awbCredentials(): array
    {
        $jne = [];
        foreach (['base_url', 'username', 'api_key', 'branch', 'cust_no'] as $key) {
            $value = $this->config->get("services.jne.{$key}");
            if (! is_string($value) || trim($value) === '') {
                $this->log->warning('JNE belum dikonfigurasi', ['missing' => $key]);
                throw ShippingUnavailable::awb();
            }
            $jne[$key] = trim($value);
        }

        return $jne;
    }

    /**
     * @return array{name: string, phone: string, address: string, city: string, zip: string}
     */
    private function shipper(): array
    {
        $shipper = [];
        foreach (['name', 'phone', 'address', 'city', 'zip'] as $key) {
            $value = $this->config->get("shipping.shipper.{$key}");
            if (! is_string($value) || trim($value) === '') {
                $this->log->warning('Data pengirim JNE belum diisi', ['missing' => "shipping.shipper.{$key}"]);
                throw ShippingUnavailable::awb();
            }
            $shipper[$key] = trim($value);
        }

        return $shipper;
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
