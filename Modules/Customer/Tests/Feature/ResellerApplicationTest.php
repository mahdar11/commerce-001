<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\Customer\Domain\Enums\CustomerGroupCode;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\ResellerApplication;
use Modules\Customer\Infrastructure\Notifications\ResellerApplicationReviewed;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(function () {
    Notification::fake();
    $this->seed(AdminRbacSeeder::class);
});

/** @return array<string, mixed> */
function resellerForm(array $overrides = []): array
{
    return [
        'store_name' => 'Toko Berkah Hijab',
        'city' => 'Bandung',
        'store_url' => 'https://instagram.com/berkahhijab',
        'monthly_estimate' => 120,
        ...$overrides,
    ];
}

function reviewer(AdminRole $role = AdminRole::OrderAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

describe('customer applies', function () {
    it('submits an application that waits for review (FR-21)', function () {
        $customer = Customer::factory()->create();

        $this->actingAs($customer, 'web')
            ->post('/account/reseller', resellerForm(['status' => 'approved', 'customer_group_id' => 2]))
            ->assertRedirect('/account/reseller')
            ->assertSessionHas('flash.success', 'Pengajuan terkirim. Kami kabari lewat email setelah ditinjau.');

        expect(ResellerApplication::sole())
            ->status->toBe('pending')
            ->store_name->toBe('Toko Berkah Hijab')
            ->reviewed_by->toBeNull()
            ->and($customer->fresh()->group())->toBe(CustomerGroupCode::Retail);

        $this->actingAs($customer, 'web')->get('/account/reseller')
            ->assertInertia(fn ($page) => $page
                ->component('Customer/Account/Reseller')
                ->where('application.status', 'pending')
                ->where('can_apply', false));
    });

    it('asks for a verified email first', function () {
        $this->actingAs(Customer::factory()->unverified()->create(), 'web')
            ->post('/account/reseller', resellerForm())
            ->assertRedirect('/email/verify');

        expect(ResellerApplication::count())->toBe(0);
    });

    it('validates the application', function (array $input, string $field) {
        $this->actingAs(Customer::factory()->create(), 'web')
            ->post('/account/reseller', resellerForm($input))
            ->assertSessionHasErrors($field);

        expect(ResellerApplication::count())->toBe(0);
    })->with([
        'store name missing' => [['store_name' => ''], 'store_name'],
        'city missing' => [['city' => ''], 'city'],
        'store url not http' => [['store_url' => 'javascript:alert(1)'], 'store_url'],
        'estimate not a number' => [['monthly_estimate' => 'banyak'], 'monthly_estimate'],
        'estimate zero' => [['monthly_estimate' => 0], 'monthly_estimate'],
    ]);

    it('refuses a second application while one is pending, and for a reseller', function () {
        $pending = Customer::factory()->create();
        ResellerApplication::factory()->for($pending)->create();
        $reseller = Customer::factory()->reseller()->create();

        $this->actingAs($pending, 'web')->post('/account/reseller', resellerForm())
            ->assertSessionHasErrors(['application' => 'Pengajuan Anda masih ditinjau.']);
        $this->actingAs($reseller, 'web')->post('/account/reseller', resellerForm())
            ->assertSessionHasErrors(['application' => 'Akun Anda sudah reseller.']);

        expect(ResellerApplication::count())->toBe(1);
    });

    it('lets a rejected customer apply again only after 30 days', function (string $status) {
        $customer = Customer::factory()->create();
        ResellerApplication::factory()->for($customer)->create(['status' => $status, 'reviewed_at' => now()->subDays(10)]);

        $this->actingAs($customer, 'web')->post('/account/reseller', resellerForm())
            ->assertSessionHasErrors('application');

        $this->travel(21)->days();
        $this->actingAs($customer, 'web')->post('/account/reseller', resellerForm())->assertSessionHasNoErrors();

        expect(ResellerApplication::where('status', 'pending')->count())->toBe(1);
    })->with(['rejected', 'revoked']);
});

describe('admin reviews', function () {
    it('lists pending applications for admins who approve resellers (FSD §8)', function () {
        $application = ResellerApplication::factory()->create();
        ResellerApplication::factory()->create(['status' => 'rejected', 'reviewed_at' => now()]);

        $this->actingAs(reviewer(), 'admin')
            ->get('/admin/resellers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Customer/Admin/Resellers/Index')
                ->where('filters.status', 'pending')
                ->has('applications.data', 1)
                ->where('applications.data.0.id', $application->id)
                ->where('applications.data.0.customer.email', $application->customer->email));
    });

    it('is closed to admins without the approval permission', function () {
        $application = ResellerApplication::factory()->create();
        $catalog = reviewer(AdminRole::CatalogAdmin);

        $this->actingAs($catalog, 'admin')->get('/admin/resellers')->assertForbidden();
        $this->actingAs($catalog, 'admin')->post("/admin/resellers/{$application->id}/approve")->assertForbidden();

        expect($application->fresh()->status)->toBe('pending');
    });

    it('approves an application and moves the customer to the reseller group', function () {
        $application = ResellerApplication::factory()->create();
        $admin = reviewer();

        $this->actingAs($admin, 'admin')
            ->post("/admin/resellers/{$application->id}/approve")
            ->assertRedirect()
            ->assertSessionHas('flash.success', 'Pengajuan Toko Berkah Hijab disetujui.');

        expect($application->fresh())
            ->status->toBe('approved')
            ->reviewed_by->toBe($admin->id)
            ->reviewed_at->not->toBeNull()
            ->and($application->customer->fresh()->group())->toBe(CustomerGroupCode::Reseller);
        Notification::assertSentTo($application->customer, ResellerApplicationReviewed::class,
            fn (ResellerApplicationReviewed $n) => $n->toMail($application->customer)->subject === 'Pengajuan reseller disetujui');
    });

    it('rejects with a reason the customer can read', function () {
        $application = ResellerApplication::factory()->create();

        $this->actingAs(reviewer(), 'admin')
            ->post("/admin/resellers/{$application->id}/reject", ['note' => ''])
            ->assertSessionHasErrors('note');

        $this->actingAs(reviewer(), 'admin')
            ->post("/admin/resellers/{$application->id}/reject", ['note' => 'Link toko tidak bisa dibuka.'])
            ->assertSessionHasNoErrors();

        expect($application->fresh())
            ->status->toBe('rejected')
            ->note->toBe('Link toko tidak bisa dibuka.')
            ->and($application->customer->fresh()->group())->toBe(CustomerGroupCode::Retail);
        Notification::assertSentTo($application->customer, ResellerApplicationReviewed::class,
            fn (ResellerApplicationReviewed $n) => in_array('Alasan: Link toko tidak bisa dibuka.', $n->toMail($application->customer)->introLines, true));
    });

    it('revokes an approved reseller back to retail', function () {
        $application = ResellerApplication::factory()->create();
        $this->actingAs(reviewer(), 'admin')->post("/admin/resellers/{$application->id}/approve");

        $this->actingAs(reviewer(), 'admin')
            ->post("/admin/resellers/{$application->id}/revoke", ['note' => 'Tidak ada pembelian 6 bulan.'])
            ->assertSessionHasNoErrors();

        expect($application->fresh()->status)->toBe('revoked')
            ->and($application->customer->fresh()->group())->toBe(CustomerGroupCode::Retail);
    });

    it('only moves an application forward from the right status', function (string $status, string $action) {
        $application = ResellerApplication::factory()->create(['status' => $status, 'reviewed_at' => now()]);

        $this->actingAs(reviewer(), 'admin')
            ->post("/admin/resellers/{$application->id}/{$action}", ['note' => 'Catatan'])
            ->assertSessionHasErrors('application');

        expect($application->fresh()->status)->toBe($status);
    })->with([
        'approve twice' => ['approved', 'approve'],
        'approve rejected' => ['rejected', 'approve'],
        'reject approved' => ['approved', 'reject'],
        'revoke pending' => ['pending', 'revoke'],
    ]);
});

it('lets the database keep one pending application per customer and known statuses', function () {
    $customer = Customer::factory()->create();
    ResellerApplication::factory()->for($customer)->create();
    $attempt = fn (Closure $insert) => fn () => DB::transaction($insert);
    $row = ['customer_id' => $customer->id, 'store_name' => 'X', 'city' => 'Y', 'created_at' => now(), 'updated_at' => now()];

    expect($attempt(fn () => DB::table('reseller_applications')->insert($row)))
        ->toThrow(QueryException::class, 'reseller_applications_one_pending')
        ->and($attempt(fn () => DB::table('reseller_applications')->insert([...$row, 'status' => 'paused'])))
        ->toThrow(QueryException::class, 'reseller_applications_status_check');
});

it('has a Svelte file for every reseller page', function () {
    $base = dirname(__DIR__, 2).'/resources/js/pages';

    foreach (['Account/Reseller', 'Admin/Resellers/Index'] as $page) {
        expect(file_exists("{$base}/{$page}.svelte"))->toBeTrue("Halaman {$page} belum ada.");
    }
});
