<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Customer\Domain\Enums\CustomerGroupCode;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

/** @return array<string, mixed> */
function registration(array $overrides = []): array
{
    return [
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
        'phone' => '081234567890',
        'password' => 'rahasia-123',
        'password_confirmation' => 'rahasia-123',
        ...$overrides,
    ];
}

describe('schema', function () {
    it('ships the retail and reseller price groups, retail being the default (FR-21)', function () {
        expect(DB::table('customer_groups')->orderBy('id')->get(['code', 'is_default', 'requires_approval'])->map(fn ($g) => (array) $g)->all())
            ->toBe([
                ['code' => 'retail', 'is_default' => true, 'requires_approval' => false],
                ['code' => 'reseller', 'is_default' => false, 'requires_approval' => true],
            ]);
    });

    it('lets the database keep a single default group', function () {
        expect(fn () => DB::table('customer_groups')->insert(['code' => 'vip', 'name' => 'VIP', 'is_default' => true, 'requires_approval' => false]))
            ->toThrow(QueryException::class, 'customer_groups_single_default');
    });

    it('treats emails case-insensitively (citext)', function () {
        Customer::factory()->create(['email' => 'Siti@Example.com']);

        expect(fn () => Customer::factory()->create(['email' => 'siti@example.com']))
            ->toThrow(QueryException::class, 'customers_email_unique');
    });
});

describe('register', function () {
    it('creates a retail customer and logs them in', function () {
        $this->post('/register', registration())
            ->assertRedirect('/account');

        $customer = Customer::sole();
        $this->assertAuthenticatedAs($customer, 'web');
        expect($customer->group())->toBe(CustomerGroupCode::Retail)
            ->and($customer->ulid)->toMatch('/^[0-9a-z]{26}$/')
            ->and(Hash::check('rahasia-123', $customer->password))->toBeTrue();
    });

    it('never takes the price group from the request (FR-21)', function () {
        $reseller = DB::table('customer_groups')->where('code', 'reseller')->value('id');

        $this->post('/register', registration(['customer_group_id' => $reseller, 'group' => 'reseller']));

        expect(Customer::sole()->group())->toBe(CustomerGroupCode::Retail);
    });

    it('validates the registration form', function (array $input, string $field) {
        Customer::factory()->create(['email' => 'dipakai@example.com']);

        $this->post('/register', registration($input))->assertSessionHasErrors($field);

        $this->assertGuest('web');
        expect(Customer::count())->toBe(1);
    })->with([
        'name missing' => [['name' => ''], 'name'],
        'email invalid' => [['email' => 'bukan-email'], 'email'],
        'email taken in another case' => [['email' => 'DIPAKAI@example.com'], 'email'],
        'password too short' => [['password' => 'abc12', 'password_confirmation' => 'abc12'], 'password'],
        'password not confirmed' => [['password_confirmation' => 'lain-123'], 'password'],
        'phone not Indonesian mobile' => [['phone' => '12345'], 'phone'],
    ]);
});

describe('login', function () {
    it('logs a customer in and sends them where they were going', function () {
        $customer = Customer::factory()->create(['email' => 'siti@example.com', 'password' => 'rahasia-123']);

        $this->get('/account')->assertRedirect('/login');
        $this->post('/login', ['email' => 'SITI@example.com', 'password' => 'rahasia-123'])
            ->assertRedirect('/account');

        $this->assertAuthenticatedAs($customer, 'web');
    });

    it('rejects a wrong password with a message that does not reveal whether the email exists', function (string $email) {
        Customer::factory()->create(['email' => 'siti@example.com', 'password' => 'rahasia-123']);

        $this->post('/login', ['email' => $email, 'password' => 'salah-123'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest('web');
    })->with(['siti@example.com', 'tidak-ada@example.com']);

    it('does not log in a deleted customer', function () {
        $customer = Customer::factory()->create(['password' => 'rahasia-123']);
        $customer->delete();

        $this->post('/login', ['email' => $customer->email, 'password' => 'rahasia-123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
    });

    it('blocks the sixth attempt within a minute with 429 (FSD §10)', function () {
        $customer = Customer::factory()->create(['password' => 'rahasia-123']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['email' => $customer->email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => $customer->email, 'password' => 'rahasia-123'])->assertStatus(429);
        $this->assertGuest('web');
    });

    it('sends a logged-in customer away from the login and register pages', function () {
        $this->actingAs(Customer::factory()->create(), 'web');

        $this->get('/login')->assertRedirect('/account');
        $this->get('/register')->assertRedirect('/account');
    });
});

it('logs the customer out without ending an admin session in the same browser', function () {
    $this->seed(AdminRbacSeeder::class);
    $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create();

    $this->actingAs($admin, 'admin')
        ->actingAs(Customer::factory()->create(), 'web')
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest('web');
    $this->assertAuthenticatedAs($admin, 'admin');
});

it('keeps customers and admins apart', function () {
    $this->seed(AdminRbacSeeder::class);

    $this->actingAs(Customer::factory()->create(), 'web')
        ->get('/admin')
        ->assertRedirect('/admin/login');

    $this->actingAs(AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create(), 'admin');
    auth('web')->logout();
    $this->get('/account')->assertRedirect('/login');
});

it('shows the account page to the customer', function () {
    $customer = Customer::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.com']);

    $this->actingAs($customer, 'web')
        ->get('/account')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/Account/Show')
            ->where('customer', ['name' => 'Siti Aminah', 'email' => 'siti@example.com', 'phone' => $customer->phone, 'group' => 'retail', 'email_verified' => true])
        );
});

it('has a Svelte file for every Customer page the server renders', function () {
    $base = dirname(__DIR__, 2).'/resources/js/pages';

    foreach (['Auth/Login', 'Auth/Register', 'Account/Show'] as $page) {
        expect(file_exists("{$base}/{$page}.svelte"))->toBeTrue("Halaman {$page} belum ada.");
    }
});
