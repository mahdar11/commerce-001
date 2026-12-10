<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Application\Data\ListingFilters;
use Modules\Catalog\Infrastructure\Queries\StorefrontCategoryQuery;
use Modules\Catalog\Infrastructure\Queries\StorefrontListingQuery;

final class ShowCategoryController
{
    public function __invoke(Request $request, string $slug, StorefrontCategoryQuery $categories, StorefrontListingQuery $listing): Response
    {
        $category = $categories->find($slug) ?? abort(404);
        $filters = ListingFilters::fromQuery($request->query())->withoutCategory();

        return Inertia::render('Catalog/Category/Show', [
            'category' => $category['category'],
            'breadcrumbs' => $category['breadcrumbs'],
            'subcategories' => $category['subcategories'],
            'filters' => $filters->toArray(),
            'facets' => $listing->facets($filters, $category['ids']),
            ...$listing->paginate($filters, $category['ids'], StorefrontCustomer::id($request)),
        ]);
    }
}
