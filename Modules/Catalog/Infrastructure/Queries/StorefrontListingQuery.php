<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Application\Data\ListingFilters;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\Tag;
use Modules\Inventory\Domain\Contracts\StockAvailability;
use Modules\Order\Domain\Contracts\SalesRanking;

/**
 * Daftar produk storefront: beranda, halaman kategori, dan pencarian (FR-08, FSD §2).
 *
 * Kata kunci dicocokkan ke nama dan kode produk (full-text `simple`, awalan kata), nama kategori, brand, dan tag,
 * awalan SKU, dan salah ketik pada nama (pg_trgm word_similarity). Filter harga dan urutan harga
 * memakai harga retail varian; harga yang tampil di kartu tetap dari PriceResolver untuk akun
 * yang membuka (CLAUDE.md aturan 2).
 *
 * @phpstan-type ProductCard array{slug: string, name: string, price: int, price_varies: bool, compare_at_price: int|null, image: array{url: string, alt: string}|null, in_stock: bool, colors: list<array{label: string, hex_color: string|null}>, badges: list<string>}
 * @phpstan-type Shelf array{cards: list<ProductCard>, price_group: string}
 * @phpstan-type Facets array{sizes: list<array{value: string, label: string}>, colors: list<array{value: string, label: string, hex_color: string|null}>, brands: list<array{value: string, label: string}>}
 */
final class StorefrontListingQuery
{
    public const PER_PAGE = 24;

    /** Batas word_similarity untuk salah ketik; "gamys" → "Gamis" = 0,5, "jaket" → "Jas Hujan" = 0,33. */
    private const TYPO_SIMILARITY = 0.5;

    private const BESTSELLER_DAYS = 90;

    private const CARD_COLORS = 6;

    public function __construct(
        private readonly PriceResolver $prices,
        private readonly StockAvailability $stock,
        private readonly SalesRanking $sales,
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /**
     * @param  list<int>|null  $categoryIds  null = semua kategori
     * @return array{products: array{data: list<ProductCard>, current_page: int, last_page: int, per_page: int, total: int}, price_group: string}
     */
    public function paginate(ListingFilters $filters, ?array $categoryIds, ?int $customerId, ?int $brandId = null, ?int $tagId = null): array
    {
        $query = $this->scope($filters, $categoryIds, $brandId, $tagId);
        $this->filterBrands($query, $filters);
        $this->filterVariants($query, $filters);
        $this->sort($query, $filters);

        $page = $query->paginate(self::PER_PAGE, ['products.id']);
        $ids = array_values(array_map(fn (Product $product) => $product->id, $page->items()));
        $shelf = $this->cards($ids, $customerId);

        return [
            'products' => [
                'data' => $shelf['cards'],
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
            'price_group' => $shelf['price_group'],
        ];
    }

    /**
     * Rak beranda: produk terbaru, atau terlaris (hanya yang pernah terjual), opsional satu tag saja.
     *
     * @param  'newest'|'bestselling'  $sort
     * @return Shelf
     */
    public function shelf(string $sort, int $limit, ?int $customerId, ?int $tagId = null): array
    {
        $query = $this->scope(new ListingFilters(sort: $sort), null, tagId: $tagId);
        $this->sort($query, new ListingFilters(sort: $sort));
        if ($sort === 'bestselling') {
            $query->where('sales.units', '>', 0);
        }

        $ids = array_values($query->limit($limit)->pluck('products.id')->map(fn (mixed $id): int => (int) $id)->all());

        return $this->cards($ids, $customerId);
    }

    /**
     * Kartu produk tersimpan (wishlist) dalam urutan $productIds. Produk yang tidak lagi dijual
     * (draft, arsip, tanpa varian aktif) dilewati, tetapi tetap tersimpan di wishlist.
     *
     * @param  list<int>  $productIds
     * @return Shelf
     */
    public function savedCards(array $productIds, ?int $customerId): array
    {
        if ($productIds === []) {
            return $this->cards([], $customerId);
        }

        $sold = $this->scope(new ListingFilters, null)
            ->whereIn('products.id', $productIds)
            ->pluck('products.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        return $this->cards(array_values(array_intersect($productIds, $sold)), $customerId);
    }

    /**
     * Pilihan ukuran, warna, dan brand yang ada pada produk dalam cakupan (kategori, gender, kata kunci),
     * tanpa memperhitungkan filter ukuran, warna, dan brand yang sedang dipilih. Di halaman brand
     * pilihan brand kosong karena brand sudah ditentukan URL.
     *
     * @param  list<int>|null  $categoryIds
     * @return Facets
     */
    public function facets(ListingFilters $filters, ?array $categoryIds, ?int $brandId = null, ?int $tagId = null): array
    {
        $products = $this->scope($filters, $categoryIds, $brandId, $tagId)->select('products.id')->toBase();

        $values = AttributeValue::query()
            ->join('attributes', 'attributes.id', '=', 'attribute_values.attribute_id')
            ->whereIn('attributes.code', ['size', 'color'])
            ->whereExists(fn (QueryBuilder $q) => $q->selectRaw('1')
                ->from('variant_attribute_values as vav')
                ->join('product_variants as v', 'v.id', '=', 'vav.variant_id')
                ->whereColumn('vav.attribute_value_id', 'attribute_values.id')
                ->where('v.status', 'active')
                ->whereNull('v.deleted_at')
                ->whereIn('v.product_id', $products))
            ->orderBy('attribute_values.sort_order')
            ->orderBy('attribute_values.id')
            ->get(['attribute_values.value', 'attribute_values.label', 'attribute_values.hex_color', 'attributes.code as attribute_code']);

        $facets = ['sizes' => [], 'colors' => [], 'brands' => $brandId === null ? $this->brandFacets($products) : []];
        foreach ($values as $value) {
            if ($value->getAttribute('attribute_code') === 'size') {
                $facets['sizes'][] = ['value' => $value->value, 'label' => $value->label];
            } else {
                $facets['colors'][] = ['value' => $value->value, 'label' => $value->label, 'hex_color' => $value->hex_color];
            }
        }

        return $facets;
    }

    /**
     * Produk aktif yang punya varian aktif, dibatasi kategori, brand, tag, gender, dan kata kunci.
     *
     * @param  list<int>|null  $categoryIds
     * @return Builder<Product>
     */
    private function scope(ListingFilters $filters, ?array $categoryIds, ?int $brandId = null, ?int $tagId = null): Builder
    {
        $query = Product::query()
            ->where('products.status', ProductStatus::Active->value)
            ->whereExists(fn (QueryBuilder $q) => $this->activeVariants($q));

        if ($categoryIds !== null) {
            $query->whereIn('products.category_id', $categoryIds);
        }

        if ($brandId !== null) {
            $query->where('products.brand_id', $brandId);
        }

        if ($tagId !== null) {
            $query->whereIn('products.id', fn (QueryBuilder $q) => $q->select('product_id')->from('product_tag')->where('tag_id', $tagId));
        }

        if ($filters->gender !== null) {
            // Kategori unisex (mis. tas) tetap relevan untuk pembeli pria maupun wanita.
            $query->whereIn('products.category_id', fn (QueryBuilder $q) => $q->select('id')
                ->from('categories')
                ->whereIn('gender', [$filters->gender, 'unisex']));
        }

        if ($filters->q !== null) {
            $this->matchKeyword($query, $filters->q);
        }

        return $query;
    }

    /** @return list<array{value: string, label: string}> */
    private function brandFacets(QueryBuilder $products): array
    {
        return array_values(DB::table('brands')
            ->whereIn('id', (clone $products)->reorder()->select('products.brand_id')->whereNotNull('products.brand_id'))
            ->orderByRaw('lower(name)')
            ->get(['slug', 'name'])
            ->map(fn (object $brand) => ['value' => (string) $brand->slug, 'label' => (string) $brand->name])
            ->all());
    }

    /** @param Builder<Product> $query */
    private function filterBrands(Builder $query, ListingFilters $filters): void
    {
        if ($filters->brands !== []) {
            $query->whereIn('products.brand_id', fn (QueryBuilder $q) => $q->select('id')->from('brands')->whereIn('slug', $filters->brands));
        }
    }

    private function activeVariants(QueryBuilder $query): QueryBuilder
    {
        return $query->selectRaw('1')
            ->from('product_variants as v')
            ->whereColumn('v.product_id', 'products.id')
            ->where('v.status', 'active')
            ->whereNull('v.deleted_at');
    }

    /** @param Builder<Product> $query */
    private function matchKeyword(Builder $query, string $keyword): void
    {
        $tsQuery = $this->prefixTsQuery($keyword);
        $skuPrefix = strtoupper(addcslashes($keyword, '%_\\')).'%';

        $query->where(function (Builder $match) use ($keyword, $tsQuery, $skuPrefix) {
            if ($tsQuery !== null) {
                $match->whereRaw("products.search_vector @@ to_tsquery('simple', ?)", [$tsQuery])
                    ->orWhereIn('products.category_id', fn (QueryBuilder $q) => $q->select('id')
                        ->from('categories')
                        ->whereRaw("to_tsvector('simple', name) @@ to_tsquery('simple', ?)", [$tsQuery]))
                    ->orWhereIn('products.brand_id', fn (QueryBuilder $q) => $q->select('id')
                        ->from('brands')
                        ->whereRaw("to_tsvector('simple', name) @@ to_tsquery('simple', ?)", [$tsQuery]))
                    ->orWhereIn('products.id', fn (QueryBuilder $q) => $q->select('pt.product_id')
                        ->from('product_tag as pt')
                        ->join('tags', 'tags.id', '=', 'pt.tag_id')
                        ->whereRaw("to_tsvector('simple', tags.name) @@ to_tsquery('simple', ?)", [$tsQuery]));
            }

            $match->orWhereRaw('word_similarity(?, products.name) >= ?', [$keyword, self::TYPO_SIMILARITY])
                ->orWhereExists(fn (QueryBuilder $q) => $q->selectRaw('1')
                    ->from('product_variants as sv')
                    ->whereColumn('sv.product_id', 'products.id')
                    ->whereNull('sv.deleted_at')
                    ->whereRaw('upper(sv.sku) like ?', [$skuPrefix]));
        });
    }

    /**
     * "gamis hitam" → "gamis:* & hitam:*". Hanya huruf dan angka yang lolos, jadi sintaks
     * tsquery dari pembeli (&, |, !, :*) tidak pernah sampai ke to_tsquery.
     */
    private function prefixTsQuery(string $keyword): ?string
    {
        $terms = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return $terms === [] ? null : implode(' & ', array_map(fn (string $term) => $term.':*', array_slice($terms, 0, 8)));
    }

    /**
     * Ukuran, warna, harga, dan stok harus cocok pada varian yang sama: "Hitam ukuran M" tidak
     * terpenuhi oleh produk yang hanya punya Hitam-S dan Navy-M.
     *
     * @param  Builder<Product>  $query
     */
    private function filterVariants(Builder $query, ListingFilters $filters): void
    {
        if ($filters->sizes === [] && $filters->colors === [] && $filters->minPrice === null
            && $filters->maxPrice === null && ! $filters->inStock) {
            return;
        }

        $stocked = $filters->inStock ? $this->stockedVariantIds() : null;

        $query->whereExists(function (QueryBuilder $q) use ($filters, $stocked) {
            $this->activeVariants($q);

            if ($filters->minPrice !== null) {
                $q->where('v.price', '>=', $filters->minPrice);
            }
            if ($filters->maxPrice !== null) {
                $q->where('v.price', '<=', $filters->maxPrice);
            }
            foreach (['size' => $filters->sizes, 'color' => $filters->colors] as $attribute => $codes) {
                if ($codes !== []) {
                    $q->whereExists(fn (QueryBuilder $values) => $values->selectRaw('1')
                        ->from('variant_attribute_values as vav')
                        ->join('attribute_values as av', 'av.id', '=', 'vav.attribute_value_id')
                        ->join('attributes as a', 'a.id', '=', 'av.attribute_id')
                        ->whereColumn('vav.variant_id', 'v.id')
                        ->where('a.code', $attribute)
                        ->whereIn('av.value', $codes));
                }
            }
            if ($stocked !== null) {
                $q->whereIn('v.id', $stocked);
            }
        });
    }

    /** @return list<int> varian aktif yang masih bisa dibeli (stok tersedia > 0) */
    private function stockedVariantIds(): array
    {
        $ids = array_values(ProductVariant::query()->where('status', 'active')->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());

        return array_keys(array_filter($this->stock->availableFor($ids), fn (int $available) => $available > 0));
    }

    /** @param Builder<Product> $query */
    private function sort(Builder $query, ListingFilters $filters): void
    {
        match ($filters->sort) {
            'relevance' => $this->sortByRelevance($query, (string) $filters->q),
            'price_asc', 'price_desc' => $query->orderByRaw(
                "(SELECT min(pv.price) FROM product_variants pv WHERE pv.product_id = products.id AND pv.status = 'active' AND pv.deleted_at IS NULL) "
                .($filters->sort === 'price_asc' ? 'ASC' : 'DESC'),
            ),
            'bestselling' => $this->joinSales($query)->orderByRaw('coalesce(sales.units, 0) DESC'),
            default => null,
        };

        $query->orderByRaw('coalesce(products.published_at, products.created_at) DESC')->orderByDesc('products.id');
    }

    /** @param Builder<Product> $query */
    private function sortByRelevance(Builder $query, string $keyword): void
    {
        $tsQuery = $this->prefixTsQuery($keyword);
        $rank = $tsQuery === null ? '0' : "ts_rank(products.search_vector, to_tsquery('simple', ?), 1)";
        $bindings = $tsQuery === null ? [] : [$tsQuery];

        // Nama yang persis sama mengalahkan nama yang hanya memuat kata itu.
        $query->orderByRaw("({$rank} + word_similarity(?, products.name) + similarity(?, products.name)) DESC", [...$bindings, $keyword, $keyword]);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function joinSales(Builder $query): Builder
    {
        $units = $this->sales->unitsSoldByVariant(Carbon::now()->subDays(self::BESTSELLER_DAYS));

        $sales = DB::query()
            ->fromRaw('unnest(?::bigint[], ?::bigint[]) AS s(variant_id, units)', [
                '{'.implode(',', array_map('intval', array_keys($units))).'}',
                '{'.implode(',', array_map('intval', array_values($units))).'}',
            ])
            ->join('product_variants as pv', 'pv.id', '=', 's.variant_id')
            ->groupBy('pv.product_id')
            ->selectRaw('pv.product_id, sum(s.units) AS units');

        return $query->leftJoinSub($sales, 'sales', 'sales.product_id', '=', 'products.id');
    }

    /**
     * Kartu produk dalam urutan $productIds. Harga "mulai" = harga satu potong termurah dari
     * PriceResolver untuk pembeli ini.
     *
     * @param  list<int>  $productIds
     * @return Shelf
     */
    private function cards(array $productIds, ?int $customerId): array
    {
        if ($productIds === []) {
            return ['cards' => [], 'price_group' => 'retail'];
        }

        $products = Product::query()->whereIn('id', $productIds)->get(['id', 'name', 'slug'])->keyBy('id');
        $variants = ProductVariant::query()
            ->whereIn('product_id', $productIds)
            ->where('status', 'active')
            ->with('attributeValues.attribute')
            ->orderBy('id')
            ->get()
            ->groupBy('product_id');

        $variantIds = array_values($variants->flatten(1)->map(fn (ProductVariant $variant) => $variant->id)->all());
        $tables = $this->prices->priceTables($variantIds, $customerId);
        $available = $this->stock->availableFor($variantIds);
        $images = $this->firstImages($productIds);
        $badges = $this->badges($productIds);

        $priceGroup = 'retail';
        foreach ($tables as $table) {
            if ($table->tiers !== []) {
                $priceGroup = $table->priceGroup;
                break;
            }
        }

        $cards = [];
        foreach ($productIds as $id) {
            $product = $products->get($id);
            $own = $variants->get($id);
            if ($product === null || $own === null) {
                continue;
            }

            $price = null;
            $compareAt = null;
            $prices = [];
            $inStock = false;
            foreach ($own as $variant) {
                $unit = $tables[$variant->id]->unitPriceFor(1)->amount;
                $prices[] = $unit;
                $inStock = $inStock || ($available[$variant->id] ?? 0) > 0;
                $strike = $variant->compare_at_price !== null && $variant->compare_at_price > $unit ? $variant->compare_at_price : null;

                if ($price === null || $unit < $price) {
                    [$price, $compareAt] = [$unit, $strike];
                } elseif ($unit === $price && $strike !== null && $strike > (int) $compareAt) {
                    $compareAt = $strike;
                }
            }

            $cards[] = [
                'slug' => $product->slug,
                'name' => $product->name,
                'price' => (int) $price,
                'price_varies' => count(array_unique($prices)) > 1,
                'compare_at_price' => $compareAt,
                'image' => $images[$id] ?? null,
                'in_stock' => $inStock,
                'colors' => $this->colors($own),
                'badges' => $badges[$id] ?? [],
            ];
        }

        return ['cards' => $cards, 'price_group' => $priceGroup];
    }

    /**
     * @param  Collection<int, ProductVariant>  $variants
     * @return list<array{label: string, hex_color: string|null}>
     */
    private function colors($variants): array
    {
        return array_values($variants
            ->flatMap(fn (ProductVariant $variant) => $variant->attributeValues)
            ->filter(fn (AttributeValue $value) => $value->attribute->code === 'color')
            ->unique('id')
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->take(self::CARD_COLORS)
            ->map(fn (AttributeValue $value) => ['label' => $value->label, 'hex_color' => $value->hex_color])
            ->values()
            ->all());
    }

    /**
     * Nama tag berlabel (show_badge) tiap produk, urut nama, paling banyak Tag::BADGES_PER_CARD.
     *
     * @param  list<int>  $productIds
     * @return array<int, list<string>>
     */
    private function badges(array $productIds): array
    {
        $badges = [];
        foreach (DB::table('product_tag')
            ->join('tags', 'tags.id', '=', 'product_tag.tag_id')
            ->whereIn('product_tag.product_id', $productIds)
            ->where('tags.show_badge', true)
            ->orderByRaw('lower(tags.name)')
            ->get(['product_tag.product_id', 'tags.name']) as $row) {
            $productId = (int) $row->product_id;
            if (count($badges[$productId] ?? []) < Tag::BADGES_PER_CARD) {
                $badges[$productId][] = (string) $row->name;
            }
        }

        return $badges;
    }

    /**
     * Foto pertama (sort_order terkecil) tiap produk.
     *
     * @param  list<int>  $productIds
     * @return array<int, array{url: string, alt: string}>
     */
    private function firstImages(array $productIds): array
    {
        $disk = $this->storage->disk((string) $this->config->get('catalog.images.disk'));

        $images = [];
        foreach (ProductImage::query()
            ->whereIn('product_id', $productIds)
            ->orderBy('product_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['product_id', 'path', 'thumb_path', 'alt']) as $image) {
            $images[$image->product_id] ??= ['url' => $disk->url($image->smallPath()), 'alt' => $image->alt];
        }

        return $images;
    }
}
