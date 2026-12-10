<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Customer\Database\Factories\ResellerApplicationFactory;

/**
 * @property int $id
 * @property int $customer_id
 * @property string $store_name
 * @property string $city
 * @property string|null $store_url
 * @property int|null $monthly_estimate
 * @property string $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $note
 * @property Carbon $created_at
 * @property-read Customer $customer
 */
final class ResellerApplication extends Model
{
    /** @use HasFactory<ResellerApplicationFactory> */
    use HasFactory;

    protected $table = 'reseller_applications';

    /**
     * Status dan data peninjauan tidak fillable: hanya diubah lewat ResellerApplications.
     *
     * @var list<string>
     */
    protected $fillable = ['store_name', 'city', 'store_url', 'monthly_estimate'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'monthly_estimate' => 'integer'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    protected static function newFactory(): ResellerApplicationFactory
    {
        return ResellerApplicationFactory::new();
    }
}
