<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Order\Domain\Enums\ComplaintCategory;

/**
 * @property int $id
 * @property int $order_id
 * @property int $customer_id
 * @property ComplaintCategory $category
 * @property string $description
 * @property Carbon $created_at
 * @property Carbon|null $resolved_at
 * @property int|null $resolved_by admin_users.id
 * @property string|null $resolution_note
 */
final class OrderComplaint extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'order_complaints';

    /** @var list<string> */
    protected $fillable = ['order_id', 'customer_id', 'category', 'description'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => ComplaintCategory::class,
            'order_id' => 'integer',
            'customer_id' => 'integer',
            'resolved_at' => 'datetime',
            'resolved_by' => 'integer',
        ];
    }
}
