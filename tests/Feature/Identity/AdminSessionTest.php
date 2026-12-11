<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Factories\AdminUserFactory;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use PragmaRX\Google2FA\Google2FA;

beforeEach(fn () => $this->seed(AdminRbacSeeder::class));
afterEach(fn () => Carbon::setTestNow());

/** Masuk lewat form dan 2FA, seperti di peramban, supaya sesinya sungguhan. */
function adminLogsIn(AdminUser $admin): void
{
    test()->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);
    test()->post('/admin/two-factor-challenge', ['code' => (new Google2FA)->getCurrentOtp(AdminUserFactory::TEST_TOTP_SECRET)])->assertSessionHasNoErrors();
    test()->get('/admin')->assertOk();
    app('auth')->forgetGuards();
}

function sessionAdmin(): AdminUser
{
    return AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create();
}

it('ends the session of a deactivated admin at once', function () {
    $admin = sessionAdmin();
    adminLogsIn($admin);
    AdminUser::findOrFail($admin->id)->update(['is_active' => false]);

    $this->get('/admin')->assertRedirect('/admin/login')->assertSessionHas('flash.success', 'Akun ini sudah dinonaktifkan.');
    expect(Auth::guard('admin')->check())->toBeFalse();
    app('auth')->forgetGuards();
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('ends every session when the password or 2FA is replaced (T9)', function (array $change) {
    $admin = sessionAdmin();
    adminLogsIn($admin);
    AdminUser::findOrFail($admin->id)->forceFill($change)->save();

    // Tanpa ini, ponsel yang hilang bisa memasang 2FA baru memakai sesi yang masih terbuka.
    $this->get('/admin/two-factor/setup')->assertRedirect('/admin/login');
})->with([
    'password' => [['password' => 'kata-sandi-baru-9']],
    '2FA reset' => [['two_factor_secret' => null, 'two_factor_confirmed_at' => null]],
]);

it('ends the session after 30 idle minutes (FSD §8)', function () {
    Carbon::setTestNow('2026-12-10 03:00:00');
    adminLogsIn(sessionAdmin());

    Carbon::setTestNow('2026-12-10 03:29:00');
    $this->get('/admin')->assertOk();
    app('auth')->forgetGuards();
    Carbon::setTestNow('2026-12-10 03:58:00');
    $this->get('/admin')->assertOk();
    app('auth')->forgetGuards();

    Carbon::setTestNow('2026-12-10 04:29:00');
    $this->get('/admin')->assertRedirect('/admin/login')
        ->assertSessionHas('flash.success', 'Sesi berakhir karena 30 menit tidak ada aktivitas. Silakan masuk lagi.');
});

it('answers background calls with 401', function () {
    $admin = sessionAdmin();
    adminLogsIn($admin);
    AdminUser::findOrFail($admin->id)->update(['is_active' => false]);

    $this->getJson('/admin')->assertUnauthorized();
});

it('leaves the buyer session in the same browser alone', function () {
    $admin = sessionAdmin();
    $customer = Customer::factory()->create();
    adminLogsIn($admin);
    AdminUser::findOrFail($admin->id)->update(['is_active' => false]);

    $this->actingAs($customer, 'web')->get('/account')->assertOk();
    expect(Auth::guard('admin')->check())->toBeFalse();
});

it('keeps an admin signed in while setting up 2FA', function () {
    $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->create();
    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);

    $this->get('/admin/two-factor/setup')->assertOk();
    $code = (new Google2FA)->getCurrentOtp(decrypt(AdminUser::findOrFail($admin->id)->two_factor_secret));
    app('auth')->forgetGuards();
    $this->post('/admin/user/confirmed-two-factor-authentication', ['code' => $code])->assertSessionHasNoErrors();
    app('auth')->forgetGuards();

    $this->get('/admin')->assertOk();
});

it('remembers when an admin last signed in', function () {
    Carbon::setTestNow('2026-12-10 03:00:00');
    $admin = sessionAdmin();

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);
    expect(AdminUser::findOrFail($admin->id)->last_login_at)->toBeNull();

    adminLogsIn($admin);
    expect(AdminUser::findOrFail($admin->id)->last_login_at?->toIso8601String())->toBe('2026-12-10T03:00:00+00:00');
});

it('does not count a buyer sign-in as an admin sign-in', function () {
    $admin = sessionAdmin();
    Auth::guard('web')->login(Customer::factory()->create());

    expect(AdminUser::findOrFail($admin->id)->last_login_at)->toBeNull();
});
