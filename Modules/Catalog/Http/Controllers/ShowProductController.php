<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Infrastructure\Queries\StorefrontProductQuery;

final class ShowProductController
{
    public function __invoke(Request $request, string $slug, StorefrontProductQuery $products): Response
    {
        $customer = $request->user('web');
        $page = $products->find($slug, $customer === null ? null : (int) $customer->getAuthIdentifier());

        if ($page === null) {
            abort(404);
        }

        return Inertia::render('Catalog/Product/Show', $page);
    }
}
