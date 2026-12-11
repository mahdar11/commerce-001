<?php

declare(strict_types=1);

use Modules\Catalog\Application\Data\ListingFilters;

describe('listing filters from the query string (FSD §2 pencarian & filter)', function () {
    it('defaults to newest with nothing filtered', function () {
        $filters = ListingFilters::fromQuery([]);

        expect($filters->toArray())->toBe([
            'q' => null,
            'category' => null,
            'gender' => null,
            'min_price' => null,
            'max_price' => null,
            'size' => [],
            'color' => [],
            'brand' => [],
            'in_stock' => false,
            'sort' => 'newest',
        ])->and($filters->isFiltered())->toBeFalse();
    });

    it('cleans the keyword and sorts by relevance when there is one', function () {
        $filters = ListingFilters::fromQuery(['q' => "  gamis \n  hitam  "]);

        expect($filters->q)->toBe('gamis hitam')
            ->and($filters->sort)->toBe('relevance')
            ->and(ListingFilters::fromQuery(['q' => '   '])->q)->toBeNull()
            ->and(mb_strlen((string) ListingFilters::fromQuery(['q' => str_repeat('a', 300)])->q))->toBe(100)
            ->and(ListingFilters::fromQuery(['q' => ['array']])->q)->toBeNull();
    });

    it('falls back to newest for relevance without a keyword and for unknown sorts', function () {
        expect(ListingFilters::fromQuery(['sort' => 'relevance'])->sort)->toBe('newest')
            ->and(ListingFilters::fromQuery(['sort' => 'drop table'])->sort)->toBe('newest')
            ->and(ListingFilters::fromQuery(['q' => 'gamis', 'sort' => 'price_desc'])->sort)->toBe('price_desc')
            ->and(ListingFilters::fromQuery(['sort' => 'bestselling'])->sort)->toBe('bestselling');
    });

    it('reads sizes and colors as comma lists or arrays, uppercased, deduplicated, junk dropped', function () {
        $filters = ListingFilters::fromQuery(['size' => 'm, L,,m,<script>', 'color' => ['htm', 'NVY', ['x']]]);

        expect($filters->sizes)->toBe(['M', 'L'])
            ->and($filters->colors)->toBe(['HTM', 'NVY'])
            ->and(ListingFilters::fromQuery(['size' => implode(',', range(1, 40))])->sizes)->toHaveCount(20);
    });

    it('accepts whole rupiah prices only and swaps a reversed range', function () {
        expect(ListingFilters::fromQuery(['min_price' => 'abc', 'max_price' => '-5'])->minPrice)->toBeNull()
            ->and(ListingFilters::fromQuery(['min_price' => '100000.5'])->minPrice)->toBeNull()
            ->and(ListingFilters::fromQuery(['max_price' => '99999999999999'])->maxPrice)->toBeNull();

        $reversed = ListingFilters::fromQuery(['min_price' => '200000', 'max_price' => '100000']);
        expect([$reversed->minPrice, $reversed->maxPrice])->toBe([100_000, 200_000]);
    });

    it('accepts known genders, a category slug and an in-stock flag', function () {
        $filters = ListingFilters::fromQuery(['gender' => 'women', 'category' => 'busana-muslim', 'in_stock' => '1']);

        expect($filters->gender)->toBe('women')
            ->and($filters->category)->toBe('busana-muslim')
            ->and($filters->inStock)->toBeTrue()
            ->and($filters->isFiltered())->toBeTrue()
            ->and(ListingFilters::fromQuery(['gender' => 'unisex'])->gender)->toBeNull()
            ->and(ListingFilters::fromQuery(['category' => '../etc'])->category)->toBeNull()
            ->and(ListingFilters::fromQuery(['in_stock' => 'yes please'])->inStock)->toBeFalse();
    });

    it('reads brands as lowercase slugs, deduplicated, junk dropped, and drops them where the brand is fixed', function () {
        $filters = ListingFilters::fromQuery(['brand' => 'zahra, Amira,,zahra,../x,rumah-mukena']);

        expect($filters->brands)->toBe(['zahra', 'amira', 'rumah-mukena'])
            ->and($filters->isFiltered())->toBeTrue()
            ->and(ListingFilters::fromQuery(['brand' => ['zahra', ['x']]])->brands)->toBe(['zahra'])
            ->and(ListingFilters::fromQuery(['brand' => implode(',', array_map(fn ($i) => "b{$i}", range(1, 40)))])->brands)->toHaveCount(20)
            ->and($filters->withoutBrands()->brands)->toBe([])
            ->and($filters->withoutCategory()->brands)->toBe(['zahra', 'amira', 'rumah-mukena']);
    });
});
