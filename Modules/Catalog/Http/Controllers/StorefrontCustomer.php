<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;

/** Id pembeli yang login di guard web, untuk harga dari PriceResolver; null untuk tamu. */
final class StorefrontCustomer
{
    public static function id(Request $request): ?int
    {
        $customer = $request->user('web');

        return $customer === null ? null : (int) $customer->getAuthIdentifier();
    }
}
