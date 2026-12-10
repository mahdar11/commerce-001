<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ledger append-only: tidak pernah di-update atau dihapus dari aplikasi (ERD).
 */
final class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'stock_movements';

    /** @var list<string> */
    protected $fillable = ['variant_id', 'type', 'qty', 'reference_type', 'reference_id', 'note'];
}
