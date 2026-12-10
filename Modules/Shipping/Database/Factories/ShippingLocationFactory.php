<?php

declare(strict_types=1);

namespace Modules\Shipping\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;

/**
 * @extends Factory<ShippingLocation>
 */
final class ShippingLocationFactory extends Factory
{
    protected $model = ShippingLocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'province' => 'Jawa Barat',
            'city' => 'Kota Bandung',
            'district' => 'Kecamatan '.fake()->unique()->bothify('???##'),
            'postal_code' => fake()->numerify('4####'),
            'jne_destination_code' => strtoupper(fake()->bothify('???#####')),
        ];
    }
}
