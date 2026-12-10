<?php

declare(strict_types=1);

namespace Modules\Customer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Customer\Domain\Enums\CustomerGroupCode;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerGroup;

/**
 * @extends Factory<Customer>
 */
final class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '0812'.fake()->numerify('########'),
            'password' => 'password',
            'email_verified_at' => now(),
            // Model buatan factory hanya punya atribut yang diisi; logout membaca remember_token.
            'remember_token' => null,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function reseller(): static
    {
        return $this->state(fn () => ['customer_group_id' => CustomerGroup::idFor(CustomerGroupCode::Reseller)]);
    }
}
