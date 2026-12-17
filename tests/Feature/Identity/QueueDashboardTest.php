<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Laravel\Horizon\Contracts\JobRepository;
use Laravel\Horizon\Jobs\RetryFailedJob;
use Modules\Audit\Infrastructure\Models\ActivityLog;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Factories\AdminUserFactory;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use PragmaRX\Google2FA\Google2FA;

beforeEach(fn () => $this->seed(AdminRbacSeeder::class));
afterEach(fn () => Carbon::setTestNow());

function queueAdmin(AdminRole $role = AdminRole::SuperAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

describe('the queue dashboard (FR-02, T9)', function () {
    it('opens for a Super Admin with 2FA', function () {
        $this->actingAs(queueAdmin(), 'admin')->get('/admin/horizon')->assertOk()->assertSee('Horizon');
    });

    it('sends guests and buyers to the admin login', function () {
        $this->get('/admin/horizon')->assertRedirect('/admin/login');
        $this->getJson('/admin/horizon/api/jobs/failed')->assertUnauthorized();

        $this->actingAs(Customer::factory()->create(), 'web')->get('/admin/horizon')->assertRedirect('/admin/login');
    });

    it('asks for 2FA setup first', function () {
        $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->create();

        $this->actingAs($admin, 'admin')->get('/admin/horizon')->assertRedirect(route('admin.two-factor.setup'));
    });

    it('stays closed to other roles, page and data alike', function (AdminRole $role) {
        $this->actingAs(queueAdmin($role), 'admin');

        $this->get('/admin/horizon')->assertForbidden();
        $this->getJson('/admin/horizon/api/jobs/failed')->assertForbidden();
        $this->postJson('/admin/horizon/api/jobs/retry/abc')->assertForbidden();
    })->with([AdminRole::CatalogAdmin, AdminRole::OrderAdmin, AdminRole::WarehouseStaff]);

    it('records who retried a failed job (FR-20)', function () {
        Bus::fake([RetryFailedJob::class]);
        $admin = queueAdmin();

        $this->actingAs($admin, 'admin')->postJson('/admin/horizon/api/jobs/retry/job-1')->assertOk();

        Bus::assertDispatched(RetryFailedJob::class);
        expect(ActivityLog::sole()->only(['causer_id', 'event', 'subject_id']))->toBe(['causer_id' => $admin->id, 'event' => 'horizon.retry-jobs.show', 'subject_id' => 'job-1']);
    });

    it('does not keep an idle session alive by refreshing itself (FSD §8)', function () {
        $this->mock(JobRepository::class)->shouldReceive('getPending')->andReturn(collect())->shouldReceive('countPending')->andReturn(0);
        Carbon::setTestNow('2026-12-10 03:00:00');
        $admin = queueAdmin();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);
        $this->post('/admin/two-factor-challenge', ['code' => (new Google2FA)->getCurrentOtp(AdminUserFactory::TEST_TOTP_SECRET)])->assertSessionHasNoErrors();
        app('auth')->forgetGuards();
        $this->get('/admin/horizon')->assertOk();
        app('auth')->forgetGuards();

        Carbon::setTestNow('2026-12-10 03:29:00');
        $this->getJson('/admin/horizon/api/jobs/pending')->assertOk();
        app('auth')->forgetGuards();

        Carbon::setTestNow('2026-12-10 03:31:00');
        $this->getJson('/admin/horizon/api/jobs/pending')->assertUnauthorized();
        app('auth')->forgetGuards();
        $this->get('/admin')->assertRedirect('/admin/login');
    });
});
