<?php

declare(strict_types=1);

namespace Modules\Customer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\ResellerApplication;

/**
 * @extends Factory<ResellerApplication>
 */
final class ResellerApplicationFactory extends Factory
{
    protected $model = ResellerApplication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'store_name' => 'Toko Berkah Hijab',
            'city' => 'Bandung',
            'store_url' => 'https://instagram.com/berkahhijab',
            'monthly_estimate' => 120,
            'status' => 'pending',
        ];
    }
}
