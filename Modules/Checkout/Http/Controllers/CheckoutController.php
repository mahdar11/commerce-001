<?php

declare(strict_types=1);

namespace Modules\Checkout\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Checkout\Application\PlaceOrderFromCart;
use Modules\Checkout\Http\Requests\CheckoutRequest;
use Modules\Checkout\Infrastructure\Idempotency\IdempotencyConflict;
use Modules\Checkout\Infrastructure\Idempotency\IdempotencyKeys;
use Throwable;

final class CheckoutController
{
    private const SCOPE = 'checkout';

    public function __invoke(CheckoutRequest $request, PlaceOrderFromCart $place, IdempotencyKeys $keys): JsonResponse
    {
        $customerId = $request->customerId();
        $key = $request->idempotencyKey();

        try {
            $replay = $keys->claim(self::SCOPE, $customerId, $key, $request->fingerprint());
        } catch (IdempotencyConflict $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => $e->errorCode], 409);
        }

        if ($replay !== null) {
            return response()->json($replay['body'], $replay['status'])->header('Idempotent-Replayed', 'true');
        }

        try {
            $body = ['data' => $place(
                $customerId,
                $request->integer('address_id'),
                (string) $request->input('shipping_service'),
                $request->notes(),
                $request->expectedTotal(),
                $request->voucherCode(),
            )];
        } catch (Throwable $e) {
            $keys->release(self::SCOPE, $customerId, $key);

            throw $e;
        }

        $keys->complete(self::SCOPE, $customerId, $key, 201, $body);

        return response()->json($body, 201);
    }
}
