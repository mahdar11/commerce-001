<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Order\Domain\Contracts\PayableOrders;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentNotAllowed;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentUnavailable;
use Modules\Payment\Domain\Contracts\StartsPayments;

/** Link bayar untuk order sendiri, mis. setelah Xendit sempat gagal saat checkout. */
final class PaymentLinkController
{
    public function __invoke(Request $request, string $order, PayableOrders $orders, StartsPayments $payments): JsonResponse
    {
        $payable = $orders->findForCustomer((int) $request->user('web')?->getAuthIdentifier(), $order) ?? abort(404);

        try {
            $link = $payments->linkFor($payable->id);
        } catch (PaymentNotAllowed $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => 'PAYMENT_NOT_ALLOWED'], 409);
        } catch (PaymentUnavailable $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => 'PAYMENT_UNAVAILABLE'], 503);
        }

        return response()->json(['data' => [
            'payment_url' => $link->url,
            'expires_at' => $link->expiresAt->format(DATE_ATOM),
        ]]);
    }
}
