<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Contracts\CategoryDirectory;
use Modules\Catalog\Infrastructure\Queries\AdminCategoryQuery;

final class EloquentCategoryDirectory implements CategoryDirectory
{
    public function __construct(private readonly AdminCategoryQuery $categories) {}

    public function options(): array
    {
        return $this->categories->parentOptions();
    }

    public function ofVariants(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $rows = DB::select(<<<'SQL'
            WITH RECURSIVE path AS (
                SELECT v.id AS variant_id, c.id, c.parent_id
                FROM product_variants v
                JOIN products p ON p.id = v.product_id
                JOIN categories c ON c.id = p.category_id
                WHERE v.id = ANY(?::bigint[])
                UNION ALL
                SELECT path.variant_id, c.id, c.parent_id
                FROM categories c JOIN path ON c.id = path.parent_id
            ) CYCLE variant_id, id SET is_cycle USING visited
            SELECT variant_id, id FROM path WHERE NOT is_cycle
            SQL, ['{'.implode(',', $variantIds).'}']);

        $paths = [];
        foreach ($rows as $row) {
            $paths[(int) $row->variant_id][] = (int) $row->id;
        }

        return $paths;
    }
}
