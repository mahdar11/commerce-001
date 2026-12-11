<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Data;

/**
 * Filter dan urutan daftar produk dari query string (FSD §2: filter tersimpan di URL agar bisa
 * dibagikan dan diindeks). Halaman publik: nilai yang tidak dikenal diabaikan, bukan ditolak,
 * supaya tautan lama atau buatan tangan tetap membuka halaman.
 *
 * @phpstan-type FiltersArray array{q: string|null, category: string|null, gender: string|null, min_price: int|null, max_price: int|null, size: list<string>, color: list<string>, brand: list<string>, in_stock: bool, sort: string}
 */
final readonly class ListingFilters
{
    public const SORTS = ['relevance', 'newest', 'bestselling', 'price_asc', 'price_desc'];

    public const GENDERS = ['women', 'men', 'kids'];

    private const MAX_KEYWORD = 100;

    private const MAX_VALUES = 20;

    private const MAX_PRICE = 1_000_000_000;

    /**
     * @param  list<string>  $sizes  kode nilai atribut ukuran, mis. M, XL, 38
     * @param  list<string>  $colors  kode nilai atribut warna, mis. HTM
     * @param  list<string>  $brands  slug brand, mis. zahra
     */
    public function __construct(
        public ?string $q = null,
        public ?string $category = null,
        public ?string $gender = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public array $sizes = [],
        public array $colors = [],
        public bool $inStock = false,
        public string $sort = 'newest',
        public array $brands = [],
    ) {}

    /** @param array<mixed> $query */
    public static function fromQuery(array $query): self
    {
        $q = self::keyword($query['q'] ?? null);
        $min = self::price($query['min_price'] ?? null);
        $max = self::price($query['max_price'] ?? null);
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $sort = is_string($query['sort'] ?? null) && in_array($query['sort'], self::SORTS, true) ? $query['sort'] : null;
        if ($sort === null || ($sort === 'relevance' && $q === null)) {
            $sort = $q === null ? 'newest' : 'relevance';
        }

        $category = $query['category'] ?? null;
        $gender = $query['gender'] ?? null;

        return new self(
            q: $q,
            category: is_string($category) && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $category) === 1 && strlen($category) <= 140 ? $category : null,
            gender: is_string($gender) && in_array($gender, self::GENDERS, true) ? $gender : null,
            minPrice: $min,
            maxPrice: $max,
            sizes: self::codes($query['size'] ?? null),
            colors: self::codes($query['color'] ?? null),
            inStock: in_array($query['in_stock'] ?? null, ['1', 'true'], true),
            sort: $sort,
            brands: self::slugs($query['brand'] ?? null),
        );
    }

    /** Salinan tanpa filter kategori: dipakai di /c/{slug} (kategori dari URL) dan bila slug tidak dikenal. */
    public function withoutCategory(): self
    {
        return new self($this->q, null, $this->gender, $this->minPrice, $this->maxPrice, $this->sizes, $this->colors, $this->inStock, $this->sort, $this->brands);
    }

    /** Salinan tanpa filter brand: dipakai di /b/{slug}, tempat brand sudah ditentukan URL. */
    public function withoutBrands(): self
    {
        return new self($this->q, $this->category, $this->gender, $this->minPrice, $this->maxPrice, $this->sizes, $this->colors, $this->inStock, $this->sort);
    }

    /** Ada filter selain urutan (dipakai halaman untuk tombol "hapus filter"). */
    public function isFiltered(): bool
    {
        return $this->q !== null || $this->category !== null || $this->gender !== null
            || $this->minPrice !== null || $this->maxPrice !== null
            || $this->sizes !== [] || $this->colors !== [] || $this->brands !== [] || $this->inStock;
    }

    /** @return FiltersArray */
    public function toArray(): array
    {
        return [
            'q' => $this->q,
            'category' => $this->category,
            'gender' => $this->gender,
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'size' => $this->sizes,
            'color' => $this->colors,
            'brand' => $this->brands,
            'in_stock' => $this->inStock,
            'sort' => $this->sort,
        ];
    }

    private static function keyword(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $clean = trim((string) preg_replace('/\s+/u', ' ', $value));

        return $clean === '' ? null : mb_substr($clean, 0, self::MAX_KEYWORD);
    }

    private static function price(mixed $value): ?int
    {
        if (! is_string($value) || preg_match('/^\d{1,10}$/', $value) !== 1) {
            return null;
        }

        $price = (int) $value;

        return $price <= self::MAX_PRICE ? $price : null;
    }

    /** @return list<string> */
    private static function codes(mixed $value): array
    {
        $codes = [];
        foreach (self::items($value) as $item) {
            $code = strtoupper(trim($item));
            if (preg_match('/^[A-Z0-9]{1,16}$/', $code) === 1 && ! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return array_slice($codes, 0, self::MAX_VALUES);
    }

    /** @return list<string> */
    private static function slugs(mixed $value): array
    {
        $slugs = [];
        foreach (self::items($value) as $item) {
            $slug = strtolower(trim($item));
            if (strlen($slug) <= 100 && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) === 1 && ! in_array($slug, $slugs, true)) {
                $slugs[] = $slug;
            }
        }

        return array_slice($slugs, 0, self::MAX_VALUES);
    }

    /** @return list<string> daftar berkoma atau array query string; selain string dibuang */
    private static function items(mixed $value): array
    {
        return match (true) {
            is_string($value) => explode(',', $value),
            is_array($value) => array_values(array_filter($value, 'is_string')),
            default => [],
        };
    }
}
