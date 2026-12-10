<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Application\Data\ListingFilters;
use Modules\Catalog\Infrastructure\Queries\StorefrontCategoryQuery;
use Modules\Catalog\Infrastructure\Queries\StorefrontListingQuery;

final class SearchController
{
    public function __invoke(Request $request, StorefrontCategoryQuery $categories, StorefrontListingQuery $listing): Response
    {
        $filters = ListingFilters::fromQuery($request->query());
        $categoryIds = null;

        if ($filters->category !== null) {
            $found = $categories->find($filters->category);
            $categoryIds = $found['ids'] ?? null;
            if ($found === null) {
                $filters = $filters->withoutCategory();
            }
        }

        return Inertia::render('Catalog/Search/Index', [
            'filters' => $filters->toArray(),
            'facets' => $listing->facets($filters, $categoryIds),
            ...$listing->paginate($filters, $categoryIds, StorefrontCustomer::id($request)),
        ]);
    }
}
