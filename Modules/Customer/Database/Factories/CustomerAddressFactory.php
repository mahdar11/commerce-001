<?php

declare(strict_types=1);

namespace Modules\Customer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;

/**
 * Kecamatan milik modul Shipping, jadi pemanggil wajib memberi id-nya lewat in($locationId).
 *
 * @extends Factory<CustomerAddress>
 */
final class CustomerAddressFactory extends Factory
{
    protected $model = CustomerAddress::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'label' => 'Rumah',
            'recipient_name' => fake()->name(),
            'phone' => fake()->numerify('0812########'),
            'address_line' => 'Jl. '.fake()->streetName().' No. '.fake()->buildingNumber(),
            'postal_code' => fake()->numerify('4####'),
            'is_default' => false,
        ];
    }

    public function in(int $shippingLocationId): self
    {
        return $this->state(['shipping_location_id' => $shippingLocationId]);
    }
}
