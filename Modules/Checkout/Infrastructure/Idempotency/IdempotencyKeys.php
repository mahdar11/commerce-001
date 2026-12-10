<?php

declare(strict_types=1);

namespace Modules\Checkout\Infrastructure\Idempotency;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Facades\DB;

/**
 * Penyimpanan Idempotency-Key per (scope, pembeli, kunci). Hanya jawaban sukses yang disimpan untuk
 * diputar ulang; request yang gagal melepas kuncinya agar pembeli bisa mencoba lagi.
 */
final class IdempotencyKeys
{
    private const TABLE = 'idempotency_keys';

    public function __construct(private readonly Config $config) {}

    /**
     * Mengklaim kunci. Null = klaim berhasil, jalankan request. Array = jawaban tersimpan untuk diputar ulang.
     *
     * @return array{status: int, body: array<string, mixed>}|null
     *
     * @throws IdempotencyConflict
     */
    public function claim(string $scope, int $customerId, string $key, string $requestHash): ?array
    {
        $where = ['scope' => $scope, 'customer_id' => $customerId, 'key' => $key];

        DB::table(self::TABLE)->where($where)->where('expires_at', '<=', now())->delete();

        // ON CONFLICT DO NOTHING: dua request bersamaan, hanya satu yang mendapat kunci.
        $claimed = DB::table(self::TABLE)->insertOrIgnore([
            ...$where,
            'request_hash' => $requestHash,
            'expires_at' => now()->addHours((int) $this->config->get('checkout.idempotency_ttl_hours')),
            'created_at' => now(),
        ]);

        if ($claimed === 1) {
            return null;
        }

        $row = DB::table(self::TABLE)->where($where)->first(['request_hash', 'response_code', 'response_body']);

        if ($row === null) {
            throw IdempotencyConflict::inProgress();
        }

        if (! hash_equals((string) $row->request_hash, $requestHash)) {
            throw IdempotencyConflict::reused();
        }

        if ($row->response_code === null) {
            throw IdempotencyConflict::inProgress();
        }

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $row->response_body, true, flags: JSON_THROW_ON_ERROR);

        return ['status' => (int) $row->response_code, 'body' => $body];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public function complete(string $scope, int $customerId, string $key, int $status, array $body): void
    {
        DB::table(self::TABLE)
            ->where(['scope' => $scope, 'customer_id' => $customerId, 'key' => $key])
            ->update(['response_code' => $status, 'response_body' => json_encode($body, JSON_THROW_ON_ERROR)]);
    }

    public function release(string $scope, int $customerId, string $key): void
    {
        DB::table(self::TABLE)->where(['scope' => $scope, 'customer_id' => $customerId, 'key' => $key])->delete();
    }

    public function pruneExpired(): int
    {
        return DB::table(self::TABLE)->where('expires_at', '<=', now())->delete();
    }
}
