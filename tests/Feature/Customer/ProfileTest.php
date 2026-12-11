<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Domain\Enums\CustomerGroupCode;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

function profileOwner(array $attributes = []): Customer
{
    return Customer::factory()->create(['name' => 'Siti', 'email' => 'siti@example.test', 'phone' => '081234567890', 'password' => 'lama-1234', ...$attributes]);
}

/** Masuk lewat form, seperti di peramban, supaya sesinya sungguhan. */
function signIn(string $password = 'lama-1234'): void
{
    test()->post('/login', ['email' => 'siti@example.test', 'password' => $password])->assertSessionHasNoErrors();
}

const NEW_PASSWORD = ['current_password' => 'lama-1234', 'password' => 'baru-5678', 'password_confirmation' => 'baru-5678'];

describe('editing the profile (FR-03)', function () {
    it('shows the current profile', function () {
        $this->get('/account/profile')->assertRedirect('/login');

        $this->actingAs(profileOwner(), 'web')->get('/account/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Account/Profile')
                ->where('profile', ['name' => 'Siti', 'email' => 'siti@example.test', 'phone' => '081234567890']));
    });

    it('saves the name and phone', function () {
        $customer = profileOwner();

        $this->actingAs($customer, 'web')->put('/account/profile', ['name' => '  Siti Aminah ', 'phone' => '081298765432'])
            ->assertRedirect('/account')
            ->assertSessionHas('flash.success', 'Profil disimpan.');
        expect($customer->refresh()->only(['name', 'phone']))->toBe(['name' => 'Siti Aminah', 'phone' => '081298765432']);

        $this->actingAs($customer, 'web')->put('/account/profile', ['name' => 'Siti Aminah', 'phone' => '']);
        expect($customer->refresh()->phone)->toBeNull();
    });

    it('ignores everything else the browser sends (T6)', function () {
        $customer = profileOwner();

        $this->actingAs($customer, 'web')->put('/account/profile', [
            'name' => 'Siti', 'phone' => '', 'email' => 'lain@example.test', 'password' => 'x', 'customer_group_id' => 2, 'email_verified_at' => null,
        ]);

        expect($customer->refresh()->email)->toBe('siti@example.test')
            ->and($customer->group())->toBe(CustomerGroupCode::Retail)
            ->and(Hash::check('lama-1234', $customer->password))->toBeTrue();
    });

    it('validates', function (array $input, string $field) {
        $this->actingAs(profileOwner(), 'web')->put('/account/profile', ['name' => 'Siti', 'phone' => '', ...$input])->assertSessionHasErrors($field);
    })->with([
        'no name' => [['name' => '  '], 'name'],
        'name too long' => [['name' => str_repeat('a', 121)], 'name'],
        'bad phone' => [['phone' => '12345'], 'phone'],
    ]);
});

describe('changing the password (T9)', function () {
    it('changes it, keeping this device signed in', function () {
        $customer = profileOwner();
        $customer->forceFill(['remember_token' => 'token-lama'])->save();
        DB::table('password_reset_tokens')->insert(['email' => 'siti@example.test', 'token' => 'x', 'created_at' => now()]);
        signIn();

        $this->put('/account/password', NEW_PASSWORD)
            ->assertRedirect('/account')
            ->assertSessionHas('flash.success', 'Kata sandi diperbarui. Perangkat lain harus masuk lagi.');

        $customer->refresh();
        expect(Hash::check('baru-5678', $customer->password))->toBeTrue()
            ->and($customer->remember_token)->not->toBe('token-lama')
            ->and(DB::table('password_reset_tokens')->count())->toBe(0);
        app('auth')->forgetGuards();
        $this->get('/account')->assertOk();
    });

    it('needs the current password and a strong new one', function (array $input, string $field) {
        $customer = profileOwner();

        $this->actingAs($customer, 'web')->put('/account/password', [...NEW_PASSWORD, ...$input])->assertSessionHasErrors($field);
        expect(Hash::check('lama-1234', $customer->refresh()->password))->toBeTrue();
    })->with([
        'wrong current password' => [['current_password' => 'salah-999'], 'current_password'],
        'no current password' => [['current_password' => ''], 'current_password'],
        'not repeated' => [['password_confirmation' => 'beda-5678'], 'password'],
        'too short' => [['password' => 'a1', 'password_confirmation' => 'a1'], 'password'],
        'letters only' => [['password' => 'hurufsaja', 'password_confirmation' => 'hurufsaja'], 'password'],
        'same as before' => [['password' => 'lama-1234', 'password_confirmation' => 'lama-1234'], 'password'],
    ]);

    it('limits guessing the current password', function () {
        $customer = profileOwner();
        foreach (range(1, 6) as $_) {
            $this->actingAs($customer, 'web')->put('/account/password', [...NEW_PASSWORD, 'current_password' => 'salah-999']);
        }

        $this->actingAs($customer, 'web')->put('/account/password', NEW_PASSWORD)->assertStatus(429);
    });
});

describe('sessions after the password changes elsewhere (T9)', function () {
    it('ends every other session', function () {
        $customer = profileOwner();
        signIn();
        $this->get('/account')->assertOk();

        // Kata sandi diganti dari perangkat lain, atau lewat lupa kata sandi.
        Customer::findOrFail($customer->id)->update(['password' => 'baru-5678']);
        app('auth')->forgetGuards();

        $this->get('/account')->assertRedirect('/login')->assertSessionHas('flash.success', 'Kata sandi akun ini baru diubah. Silakan masuk lagi.');
        expect(Auth::guard('web')->check())->toBeFalse();
        $this->get('/account')->assertRedirect('/login');

        signIn('baru-5678');
        $this->get('/account')->assertOk();
    });

    it('answers API calls with 401', function () {
        $customer = profileOwner();
        signIn();
        $this->get('/account');
        Customer::findOrFail($customer->id)->update(['password' => 'baru-5678']);
        app('auth')->forgetGuards();

        $this->getJson('/api/v1/orders')->assertUnauthorized();
    });

    it('leaves the admin session in the same browser alone', function () {
        $this->seed(AdminRbacSeeder::class);
        $customer = profileOwner();
        signIn();
        $this->get('/account');
        Customer::findOrFail($customer->id)->update(['password' => 'baru-5678']);
        app('auth')->forgetGuards();
        $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create();

        $this->actingAs($admin, 'admin')->get('/account')->assertRedirect('/login');
        expect(Auth::guard('admin')->id())->toBe($admin->id);
    });
});
