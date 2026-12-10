<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Domain\Contracts\CategoryMenu;
use Modules\Catalog\Domain\Contracts\MenuCategory;
use Modules\Catalog\Infrastructure\Queries\StorefrontListingQuery;

final class HomeController
{
    private const SHELF_SIZE = 8;

    public function __invoke(Request $request, CategoryMenu $menu, StorefrontListingQuery $listing): Response
    {
        $customerId = StorefrontCustomer::id($request);
        $newest = $listing->shelf('newest', self::SHELF_SIZE, $customerId);
        $bestSellers = $listing->shelf('bestselling', self::SHELF_SIZE, $customerId);

        return Inertia::render('Catalog/Home', [
            'categories' => array_map(fn (MenuCategory $category) => ['name' => $category->name, 'slug' => $category->slug], $menu->tree()),
            'new_arrivals' => $newest['cards'],
            'best_sellers' => $bestSellers['cards'],
            'price_group' => $newest['price_group'] !== 'retail' ? $newest['price_group'] : $bestSellers['price_group'],
        ]);
    }
}
