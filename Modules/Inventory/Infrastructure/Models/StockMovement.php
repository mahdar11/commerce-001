<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Ledger append-only: tidak pernah di-update atau dihapus dari aplikasi (ERD).
 *
 * @property int $id
 * @property int $variant_id
 * @property string $type in, out, reserve, release, adjust
 * @property int $qty bertanda untuk adjust (selisih), positif untuk tipe lain
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property string|null $note
 * @property Carbon $created_at
 */
final class StockMovement extends Model
{
    public const UPDATED_AT = null;

    /** reference_type untuk mutasi yang dicatat admin (stok masuk, stock opname). */
    public const REFERENCE_ADMIN = 'admin_user';

    protected $table = 'stock_movements';

    /** @var list<string> */
    protected $fillable = ['variant_id', 'type', 'qty', 'reference_type', 'reference_id', 'note'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['qty' => 'integer', 'reference_id' => 'integer', 'variant_id' => 'integer'];
    }
}
