<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Infrastructure\Queries\StorefrontProductQuery;
use Modules\Customer\Domain\Contracts\Wishlists;

final class ShowProductController
{
    public function __invoke(Request $request, string $slug, StorefrontProductQuery $products, Wishlists $wishlists): Response
    {
        $customerId = StorefrontCustomer::id($request);
        $page = $products->find($slug, $customerId);

        if ($page === null) {
            abort(404);
        }

        // null untuk tamu: tombol simpan mengajak login dulu.
        $productId = $products->activeId($slug);
        $wishlisted = $customerId === null || $productId === null ? null : $wishlists->has($customerId, $productId);

        return Inertia::render('Catalog/Product/Show', [...$page, 'wishlisted' => $wishlisted]);
    }
}
