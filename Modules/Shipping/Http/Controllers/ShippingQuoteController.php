<?php

declare(strict_types=1);

namespace Modules\Shipping\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Shipping\Application\QuoteShipping;
use Modules\Shipping\Domain\Contracts\ShippingQuote;
use Modules\Shipping\Http\Requests\ShippingQuoteRequest;

final class ShippingQuoteController
{
    public function __invoke(ShippingQuoteRequest $request, QuoteShipping $quote): JsonResponse
    {
        $result = $quote($request->customerId(), $request->integer('address_id'));

        return response()->json([
            'data' => array_map(fn (ShippingQuote $q) => [
                'service' => $q->service,
                'name' => $q->name,
                'cost' => $q->cost->amount,
                'etd_from' => $q->etdFrom,
                'etd_to' => $q->etdTo,
            ], $result['quotes']),
            'weight_g' => $result['weight_g'],
        ]);
    }
}
