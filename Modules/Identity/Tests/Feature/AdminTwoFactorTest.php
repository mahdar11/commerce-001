<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(fn () => $this->seed(AdminRbacSeeder::class));

it('sends an admin without confirmed 2FA to the setup page instead of the dashboard', function () {
    $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->create();

    $this->actingAs($admin, 'admin')
        ->get('/admin')
        ->assertRedirect(route('admin.two-factor.setup'));
});

it('shows the 2FA setup page with a QR code and a setup key and stores the secret', function () {
    $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->create();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.two-factor.setup'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Identity/Auth/TwoFactorSetup')
            ->has('qrCodeSvg')
            ->has('setupKey'));

    expect($admin->fresh()->two_factor_secret)->not->toBeNull();
});

it('confirms 2FA with a valid TOTP code and then lets the admin into the dashboard', function () {
    $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->create();
    $this->actingAs($admin, 'admin')->get(route('admin.two-factor.setup'));

    $code = (new Google2FA)->getCurrentOtp(decrypt($admin->fresh()->two_factor_secret));

    $this->actingAs($admin, 'admin')
        ->post('/admin/user/confirmed-two-factor-authentication', ['code' => $code])
        ->assertSessionHasNoErrors();

    expect($admin->fresh()->two_factor_confirmed_at)->not->toBeNull();

    $this->actingAs($admin, 'admin')
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Identity/Dashboard'));
});

it('shows the dashboard to an admin whose 2FA is confirmed', function () {
    $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create();

    $this->actingAs($admin, 'admin')
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Identity/Dashboard'));
});

it('asks for a TOTP challenge after the password when 2FA is confirmed', function () {
    $admin = AdminUser::factory()->withTwoFactorConfirmed()->create(['password' => 'rahasia-123']);

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia-123'])
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest('admin');
});

it('logs the admin in only after a valid TOTP code', function () {
    $secret = 'JBSWY3DPEHPK3PXP';
    $admin = AdminUser::factory()->withTwoFactorConfirmed($secret)->create(['password' => 'rahasia-123']);

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'rahasia-123']);

    $this->post('/admin/two-factor-challenge', ['code' => '000000'])
        ->assertSessionHasErrors();
    $this->assertGuest('admin');

    $this->post('/admin/two-factor-challenge', ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertRedirect('/admin');
    $this->assertAuthenticatedAs($admin, 'admin');
});
