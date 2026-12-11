<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Application\Data\ListingFilters;
use Modules\Catalog\Infrastructure\Queries\StorefrontListingQuery;
use Modules\Catalog\Infrastructure\Queries\StorefrontTagQuery;

/** Produk satu tag (FR-04), mis. /t/lebaran, dengan filter dan urutan yang sama seperti halaman kategori. */
final class ShowTagController
{
    public function __invoke(Request $request, string $slug, StorefrontTagQuery $tags, StorefrontListingQuery $listing): Response
    {
        $tag = $tags->find($slug) ?? abort(404);
        $filters = ListingFilters::fromQuery($request->query())->withoutCategory();

        return Inertia::render('Catalog/Tag/Show', [
            'tag' => ['name' => $tag['name'], 'slug' => $tag['slug']],
            'filters' => $filters->toArray(),
            'facets' => $listing->facets($filters, null, tagId: $tag['id']),
            ...$listing->paginate($filters, null, StorefrontCustomer::id($request), tagId: $tag['id']),
        ]);
    }
}
