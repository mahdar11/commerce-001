<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Domain\Contracts\CategoryMenu;
use Modules\Catalog\Domain\Contracts\MenuCategory;
use Modules\Catalog\Infrastructure\Queries\CategoryCoverQuery;
use Modules\Catalog\Infrastructure\Queries\StorefrontListingQuery;
use Modules\Catalog\Infrastructure\Queries\StorefrontTagQuery;
use Modules\Cms\Domain\Contracts\HomeBanner;
use Modules\Cms\Domain\Contracts\HomeBanners;

final class HomeController
{
    private const SHELF_SIZE = 8;

    public function __invoke(Request $request, CategoryMenu $menu, StorefrontListingQuery $listing, StorefrontTagQuery $tags, CategoryCoverQuery $covers, HomeBanners $banners): Response
    {
        $customerId = StorefrontCustomer::id($request);
        $newest = $listing->shelf('newest', self::SHELF_SIZE, $customerId);
        $bestSellers = $listing->shelf('bestselling', self::SHELF_SIZE, $customerId);

        $categories = $menu->tree();
        $photos = $covers->forCategories(array_map(fn (MenuCategory $category) => $category->slug, $categories));

        // Rak tag pilihan admin, mis. "Koleksi Lebaran"; rak tanpa produk yang bisa dibeli dilewati.
        $tagShelves = [];
        foreach ($tags->homeShelves() as $tag) {
            $shelf = $listing->shelf('newest', self::SHELF_SIZE, $customerId, $tag['id']);
            if ($shelf['cards'] !== []) {
                $tagShelves[] = ['tag' => ['name' => $tag['name'], 'slug' => $tag['slug']], 'products' => $shelf['cards']];
            }
        }

        return Inertia::render('Catalog/Home', [
            'banners' => array_map(fn (HomeBanner $banner) => $banner->toArray(), $banners->live()),
            'categories' => array_map(fn (MenuCategory $category) => [
                'name' => $category->name,
                'slug' => $category->slug,
                'image_url' => $photos[$category->slug] ?? null,
            ], $categories),
            'new_arrivals' => $newest['cards'],
            'best_sellers' => $bestSellers['cards'],
            'tag_shelves' => $tagShelves,
            'price_group' => $newest['price_group'] !== 'retail' ? $newest['price_group'] : $bestSellers['price_group'],
        ]);
    }
}
