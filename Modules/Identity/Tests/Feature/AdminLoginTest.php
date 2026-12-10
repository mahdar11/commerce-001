<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(fn () => $this->seed(AdminRbacSeeder::class));

it('accepts the password and hands off to the 2FA challenge before creating a session', function () {
    $admin = AdminUser::factory()->withTwoFactorConfirmed()->create(['password' => 'rahasia-123']);

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia-123'])
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest('admin');
});

it('rejects a wrong password and keeps the admin logged out', function () {
    $admin = AdminUser::factory()->withTwoFactorConfirmed()->create(['password' => 'rahasia-123']);

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'salah'])
        ->assertSessionHasErrors('email');

    $this->assertGuest('admin');
});

it('does not log in an inactive admin even with the right password', function () {
    $admin = AdminUser::factory()->withTwoFactorConfirmed()->inactive()->create(['password' => 'rahasia-123']);

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia-123'])
        ->assertSessionHasErrors('email');

    $this->assertGuest('admin');
});

it('blocks the sixth login attempt within a minute with 429 even when the password is right (AC-11)', function () {
    $admin = AdminUser::factory()->withTwoFactorConfirmed()->create(['password' => 'rahasia-123']);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'salah']);
    }

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia-123'])
        ->assertStatus(429);

    $this->assertGuest('admin');
});
