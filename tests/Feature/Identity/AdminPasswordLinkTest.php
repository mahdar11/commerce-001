<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Audit\Infrastructure\Models\ActivityLog;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\SetAdminPassword;

afterEach(fn () => Carbon::setTestNow());

/** @return array<string, string> */
function newAdminPassword(AdminUser $admin, array $override = []): array
{
    return [
        'token' => Password::broker('admins')->createToken($admin),
        'email' => $admin->email,
        'password' => 'kata-sandi-baru-9',
        'password_confirmation' => 'kata-sandi-baru-9',
        ...$override,
    ];
}

it('emails a link that opens the page to set a password', function () {
    $admin = AdminUser::factory()->create(['name' => 'Rina', 'email' => 'rina@example.test']);
    $mail = (new SetAdminPassword('token-uji'))->toMail($admin);

    expect($mail->actionUrl)->toContain('/admin/password/token-uji')
        ->and($mail->render()->toHtml())->toContain('Rina')->toContain('24 jam');

    $this->get($mail->actionUrl)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Identity/Auth/SetPassword')->where('token', 'token-uji')->where('email', 'rina@example.test'));
});

it('sets the password and sends the admin to the login page', function () {
    $admin = AdminUser::factory()->create();

    $this->post('/admin/password', newAdminPassword($admin))
        ->assertRedirect('/admin/login')
        ->assertSessionHas('flash.success', 'Kata sandi disimpan. Silakan masuk.');

    expect(Hash::check('kata-sandi-baru-9', AdminUser::findOrFail($admin->id)->password))->toBeTrue();
    $this->assertGuest('admin');
});

it('works only once', function () {
    $input = newAdminPassword(AdminUser::factory()->create());

    $this->post('/admin/password', $input)->assertSessionHasNoErrors();
    $this->post('/admin/password', [...$input, 'password' => 'kata-sandi-lain-9', 'password_confirmation' => 'kata-sandi-lain-9'])
        ->assertSessionHasErrors(['email' => 'Link ini tidak valid atau sudah kedaluwarsa. Minta link baru ke Super Admin.']);
});

it('expires after 24 hours', function () {
    $input = newAdminPassword(AdminUser::factory()->create());
    Carbon::setTestNow(now()->addHours(24)->addMinute());

    $this->post('/admin/password', $input)->assertSessionHasErrors('email');
});

it('gives the same answer for a wrong token, an unknown email, and a closed account', function (Closure $input) {
    $admin = AdminUser::factory()->create(['password' => 'lama-12345678']);

    $this->post('/admin/password', $input($admin))
        ->assertSessionHasErrors(['email' => 'Link ini tidak valid atau sudah kedaluwarsa. Minta link baru ke Super Admin.']);
    expect(Hash::check('lama-12345678', AdminUser::findOrFail($admin->id)->password))->toBeTrue();
})->with([
    'wrong token' => [fn (AdminUser $admin) => newAdminPassword($admin, ['token' => 'salah'])],
    'unknown email' => [fn (AdminUser $admin) => newAdminPassword($admin, ['email' => 'tidak-ada@example.test'])],
    'closed account' => [function (AdminUser $admin) {
        $input = newAdminPassword($admin);
        $admin->update(['is_active' => false]);

        return $input;
    }],
]);

it('does not accept a password link meant for a buyer with the same email', function () {
    $admin = AdminUser::factory()->create(['email' => 'sama@example.test', 'password' => 'lama-12345678']);
    $customer = Customer::factory()->create(['email' => 'sama@example.test']);

    $this->post('/admin/password', newAdminPassword($admin, ['token' => Password::broker('users')->createToken($customer)]))->assertSessionHasErrors('email');

    expect(Hash::check('lama-12345678', AdminUser::findOrFail($admin->id)->password))->toBeTrue();
});

it('asks for a strong password', function (string $password, ?string $confirmation) {
    $admin = AdminUser::factory()->create();

    $this->post('/admin/password', newAdminPassword($admin, ['password' => $password, 'password_confirmation' => $confirmation ?? $password]))
        ->assertSessionHasErrors('password');
})->with([
    'too short' => ['pendek-12', null],
    'no number' => ['kata-sandi-tanpa-angka', null],
    'not repeated' => ['kata-sandi-baru-9', 'kata-sandi-beda-9'],
]);

it('limits how often a link can be tried', function () {
    foreach (range(1, 10) as $_) {
        $this->post('/admin/password', ['token' => 'salah', 'email' => 'a@example.test']);
    }

    $this->post('/admin/password', ['token' => 'salah', 'email' => 'a@example.test'])->assertTooManyRequests();
});

it('keeps the token and password out of the audit log (T12)', function () {
    $admin = AdminUser::factory()->create(['name' => 'Rina']);
    $input = newAdminPassword($admin);
    $this->post('/admin/password', $input);

    $log = ActivityLog::sole();
    expect(json_encode($log->properties))->not->toContain($input['token'])->not->toContain('kata-sandi-baru-9')
        ->and($log->properties['changes'][0]['label'])->toBe('Rina');
});
