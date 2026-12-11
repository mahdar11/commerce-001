<?php

declare(strict_types=1);

namespace Modules\Promotion\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Promotion\Infrastructure\Models\Voucher;

/**
 * @extends Factory<Voucher>
 */
final class VoucherFactory extends Factory
{
    protected $model = Voucher::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'VCR'.fake()->unique()->numberBetween(1, 99_999),
            'type' => 'fixed',
            'value' => 20_000,
            'max_discount' => null,
            'min_subtotal' => 0,
            'quota' => null,
            'per_customer_limit' => null,
            'used_count' => 0,
            'for_resellers' => false,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }
}
