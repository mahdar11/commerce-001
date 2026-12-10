<?php

declare(strict_types=1);

namespace Modules\Checkout\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Endpoint pembuat transaksi wajib membawa Idempotency-Key (FSD §1), mis. UUID dari browser. */
final class RequireIdempotencyKey
{
    public const PATTERN = '/^[A-Za-z0-9_-]{8,100}$/';

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || preg_match(self::PATTERN, $key) !== 1) {
            return response()->json([
                'message' => 'Header Idempotency-Key wajib diisi (8–100 karakter huruf, angka, - atau _).',
                'code' => 'IDEMPOTENCY_KEY_REQUIRED',
            ], 400);
        }

        return $next($request);
    }
}
