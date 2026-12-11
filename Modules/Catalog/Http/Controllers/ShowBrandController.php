<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Application\Data\ListingFilters;
use Modules\Catalog\Infrastructure\Queries\StorefrontBrandQuery;
use Modules\Catalog\Infrastructure\Queries\StorefrontListingQuery;

/** Produk satu brand (FR-04), dengan filter dan urutan yang sama seperti halaman kategori. */
final class ShowBrandController
{
    public function __invoke(Request $request, string $slug, StorefrontBrandQuery $brands, StorefrontListingQuery $listing): Response
    {
        $brand = $brands->find($slug) ?? abort(404);
        $filters = ListingFilters::fromQuery($request->query())->withoutCategory()->withoutBrands();

        return Inertia::render('Catalog/Brand/Show', [
            'brand' => ['name' => $brand['name'], 'slug' => $brand['slug'], 'logo_url' => $brand['logo_url']],
            'filters' => $filters->toArray(),
            'facets' => $listing->facets($filters, null, $brand['id']),
            ...$listing->paginate($filters, null, StorefrontCustomer::id($request), $brand['id']),
        ]);
    }
}
