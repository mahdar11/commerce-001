<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Database\Factories\CategoryFactory;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property string $gender
 * @property int $sort_order
 * @property bool $is_active
 * @property bool $requires_size_chart
 */
final class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $table = 'categories';

    /** @var list<string> */
    protected $fillable = ['parent_id', 'name', 'slug', 'gender', 'sort_order', 'is_active', 'requires_size_chart'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'requires_size_chart' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Size chart wajib kecuali kategori ini atau salah satu leluhurnya menyatakan tidak perlu (mis. Tas).
     * Penelusuran berhenti bila pohon kategori ternyata berputar.
     */
    public function requiresSizeChart(): bool
    {
        $optOut = DB::selectOne(<<<'SQL'
            WITH RECURSIVE path AS (
                SELECT id, parent_id, requires_size_chart FROM categories WHERE id = ?
                UNION ALL
                SELECT c.id, c.parent_id, c.requires_size_chart
                FROM categories c JOIN path p ON c.id = p.parent_id
            ) CYCLE id SET is_cycle USING visited
            SELECT EXISTS (SELECT 1 FROM path WHERE NOT is_cycle AND NOT requires_size_chart) AS opt_out
            SQL, [$this->id]);

        return ! (bool) ($optOut->opt_out ?? false);
    }

    protected static function newFactory(): CategoryFactory
    {
        return CategoryFactory::new();
    }
}
