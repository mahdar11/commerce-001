<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

/** Laporan keamanan 2026-12-12, S5 dan S6 (T9). */
it('limits logins from one address even when every attempt uses another email (S5)', function (string $url, int $limit) {
    for ($i = 1; $i <= $limit; $i++) {
        $this->postJson($url, ['email' => "korban{$i}@example.test", 'password' => ''])->assertUnprocessable();
    }

    $this->postJson($url, ['email' => 'korban-terakhir@example.test', 'password' => 'Rahasia123'])->assertTooManyRequests();
})->with(['store' => ['/login', 60], 'admin' => ['/admin/login', 20]]);

it('does not let a blocked address lock out a buyer elsewhere', function () {
    $customer = Customer::factory()->create(['password' => 'rahasia-123']);
    for ($i = 0; $i <= 60; $i++) {
        $this->postJson('/login', ['email' => "korban{$i}@example.test", 'password' => '']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->post('/login', ['email' => $customer->email, 'password' => 'rahasia-123'])->assertRedirect();

    $this->assertAuthenticatedAs($customer, 'web');
});

it('spends the same hashing time on an unknown or inactive admin as on a real one (S6)', function (Closure $email) {
    $this->seed(AdminRbacSeeder::class);
    $address = $email();
    $hashes = 0;
    $real = Hash::getFacadeRoot();
    foreach (['check', 'make'] as $method) {
        Hash::shouldReceive($method)->andReturnUsing(function (...$args) use ($real, $method, &$hashes) {
            $hashes++;

            return $real->{$method}(...$args);
        });
    }

    $this->postJson('/admin/login', ['email' => $address, 'password' => 'salah-sekali'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect($hashes)->toBe(1);
})->with([
    'unknown' => [fn () => 'tidak-ada@example.test'],
    'inactive' => [fn () => AdminUser::factory()->withRole(AdminRole::OrderAdmin)->create(['is_active' => false])->email],
    'real' => [fn () => AdminUser::factory()->withRole(AdminRole::OrderAdmin)->create()->email],
]);
