<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Audit\Infrastructure\Models\ActivityLog;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Domain\Exceptions\AdminChangeNotAllowed;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\SetAdminPassword;
use Modules\Identity\Infrastructure\Services\AdminUserEditor;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Notification::fake();
});

/** @param array<string, mixed> $attributes */
function staffMember(AdminRole $role = AdminRole::SuperAdmin, array $attributes = []): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create($attributes);
}

/** @param array<string, mixed> $override */
function staffInput(array $override = []): array
{
    return ['name' => 'Rina', 'email' => 'rina@example.test', 'role' => 'order-admin', ...$override];
}

describe('listing staff (FR-02)', function () {
    it('lists every admin with role and status', function () {
        $owner = staffMember(attributes: ['name' => 'Ani Pemilik', 'email' => 'ani@example.test']);
        AdminUser::factory()->withRole(AdminRole::OrderAdmin)->create(['name' => 'Budi Baru']);
        staffMember(AdminRole::WarehouseStaff, ['name' => 'Cici Keluar', 'is_active' => false]);
        $owner->forceFill(['last_login_at' => '2026-12-10 03:00:00'])->save();

        $this->actingAs($owner, 'admin')->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Identity/Admin/Users/Index')
                ->has('users', 3)
                ->where('users.0', [
                    'id' => $owner->id, 'name' => 'Ani Pemilik', 'email' => 'ani@example.test',
                    'role' => 'super-admin', 'role_label' => 'Super Admin', 'status' => 'active', 'status_label' => 'Aktif',
                    'last_login_at' => '2026-12-10T03:00:00+00:00', 'is_self' => true,
                ])
                ->where('users.1.status', 'invited')
                ->where('users.1.status_label', 'Belum pernah masuk')
                ->where('users.1.is_self', false)
                ->where('users.2.status', 'inactive'));
    });

    it('never sends password hashes or 2FA secrets to the page (T12)', function () {
        $content = $this->actingAs(staffMember(), 'admin')->get('/admin/users')->getContent();

        expect($content)->not->toContain('two_factor_secret')->not->toContain('"password"')->not->toContain('remember_token');
    });

    it('is for super admins only (T10)', function (AdminRole $role) {
        $target = staffMember(AdminRole::WarehouseStaff);
        $this->actingAs(staffMember($role), 'admin');

        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/users/create')->assertForbidden();
        $this->post('/admin/users', staffInput(['role' => 'super-admin']))->assertForbidden();
        $this->get("/admin/users/{$target->id}/edit")->assertForbidden();
        $this->put("/admin/users/{$target->id}", staffInput())->assertForbidden();
        foreach (['deactivate', 'activate', 'reset-two-factor', 'invite'] as $action) {
            $this->post("/admin/users/{$target->id}/{$action}")->assertForbidden();
        }

        expect(AdminUser::where('email', 'rina@example.test')->exists())->toBeFalse();
    })->with([AdminRole::CatalogAdmin, AdminRole::OrderAdmin, AdminRole::WarehouseStaff]);

    it('asks guests to log in', function () {
        $this->get('/admin/users')->assertRedirect('/admin/login');
    });
});

describe('adding staff', function () {
    it('creates the account with its role and emails a link to set the password', function () {
        $this->actingAs(staffMember(), 'admin')->post('/admin/users', staffInput(['name' => '  Rina ', 'email' => ' rina@example.test ']))
            ->assertRedirect('/admin/users')
            ->assertSessionHas('flash.success', 'Akun Rina dibuat. Link untuk membuat kata sandi dikirim ke rina@example.test.');

        $rina = AdminUser::where('email', 'rina@example.test')->sole();
        expect($rina->name)->toBe('Rina')
            ->and($rina->is_active)->toBeTrue()
            ->and($rina->getRoleNames()->all())->toBe(['order-admin'])
            ->and($rina->two_factor_confirmed_at)->toBeNull();
        Notification::assertSentToTimes($rina, SetAdminPassword::class, 1);
    });

    it('ignores a password, active flag, or 2FA state sent by the client (T6)', function () {
        $this->actingAs(staffMember(), 'admin')->post('/admin/users', staffInput([
            'password' => 'titipan-1234', 'is_active' => false, 'two_factor_confirmed_at' => now()->toIso8601String(),
        ]));

        $rina = AdminUser::where('email', 'rina@example.test')->sole();
        expect(Hash::check('titipan-1234', $rina->password))->toBeFalse()
            ->and($rina->is_active)->toBeTrue()
            ->and($rina->two_factor_confirmed_at)->toBeNull();
    });

    it('validates the form', function (array $input, string $field) {
        staffMember(attributes: ['email' => 'sudah@example.test']);

        $this->actingAs(AdminUser::sole(), 'admin')->post('/admin/users', staffInput($input))->assertSessionHasErrors($field);
        expect(AdminUser::count())->toBe(1);
    })->with([
        'no name' => [['name' => ' '], 'name'],
        'name too long' => [['name' => str_repeat('a', 121)], 'name'],
        'no email' => [['email' => ''], 'email'],
        'bad email' => [['email' => 'bukan-email'], 'email'],
        'email taken, other case' => [['email' => 'SUDAH@example.test'], 'email'],
        'no role' => [['role' => ''], 'role'],
        'unknown role' => [['role' => 'dewa'], 'role'],
        'role as list' => [['role' => ['super-admin']], 'role'],
    ]);
});

describe('changing staff', function () {
    it('changes name, email, and role', function () {
        $staff = staffMember(AdminRole::OrderAdmin);

        $this->actingAs(staffMember(), 'admin')->put("/admin/users/{$staff->id}", staffInput(['role' => 'warehouse-staff']))
            ->assertRedirect('/admin/users')
            ->assertSessionHas('flash.success', 'Akun Rina disimpan.');

        $staff = AdminUser::findOrFail($staff->id);
        expect($staff->only(['name', 'email']))->toBe(['name' => 'Rina', 'email' => 'rina@example.test'])
            ->and($staff->getRoleNames()->all())->toBe(['warehouse-staff']);
    });

    it('applies the new role on the next click', function () {
        $staff = staffMember(AdminRole::OrderAdmin);
        $this->actingAs($staff, 'admin')->get('/admin/orders')->assertOk();

        $this->actingAs(staffMember(), 'admin')->put("/admin/users/{$staff->id}", staffInput(['role' => 'catalog-admin']));

        $this->actingAs(AdminUser::findOrFail($staff->id), 'admin')->get('/admin/orders')->assertForbidden();
    });

    it('shows the edit page', function () {
        $staff = staffMember(AdminRole::OrderAdmin, ['name' => 'Rina', 'email' => 'rina@example.test']);

        $this->actingAs(staffMember(), 'admin')->get("/admin/users/{$staff->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Identity/Admin/Users/Edit')
                ->where('user', [
                    'id' => $staff->id, 'name' => 'Rina', 'email' => 'rina@example.test', 'role' => 'order-admin',
                    'is_active' => true, 'has_two_factor' => true, 'is_self' => false,
                ])
                ->has('roles', 4)
                ->where('roles.0', ['value' => 'super-admin', 'label' => 'Super Admin', 'summary' => AdminRole::SuperAdmin->summary()]));
    });

    it('cancels an outstanding password link when the email changes', function () {
        $staff = staffMember(AdminRole::OrderAdmin, ['email' => 'salah@example.test']);
        $token = Password::broker('admins')->createToken($staff);

        $this->actingAs(staffMember(), 'admin')->put("/admin/users/{$staff->id}", staffInput());

        $this->assertDatabaseEmpty('admin_password_reset_tokens');
        expect(Password::broker('admins')->tokenExists(AdminUser::findOrFail($staff->id), $token))->toBeFalse();
    });

    it('lets a super admin fix their own name but not their own role', function () {
        $owner = staffMember();

        $this->actingAs($owner, 'admin')->put("/admin/users/{$owner->id}", staffInput(['role' => 'super-admin']))->assertSessionHasNoErrors();
        $this->actingAs($owner, 'admin')->put("/admin/users/{$owner->id}", staffInput(['role' => 'order-admin']))
            ->assertSessionHasErrors(['role' => 'Peran akun Anda sendiri hanya bisa diubah Super Admin lain.']);

        expect(AdminUser::findOrFail($owner->id)->name)->toBe('Rina')
            ->and(AdminUser::findOrFail($owner->id)->getRoleNames()->all())->toBe(['super-admin']);
    });

    it('answers 404 for an unknown account', function () {
        $this->actingAs(staffMember(), 'admin')->get('/admin/users/999999/edit')->assertNotFound();
    });
});

describe('closing and reopening access', function () {
    it('deactivates and reactivates an account', function () {
        $staff = staffMember(AdminRole::OrderAdmin, ['name' => 'Rina']);
        $token = Password::broker('admins')->createToken($staff);

        $this->actingAs(staffMember(), 'admin')->post("/admin/users/{$staff->id}/deactivate")
            ->assertRedirect()->assertSessionHas('flash.success', 'Akun Rina dinonaktifkan.');
        expect(AdminUser::findOrFail($staff->id)->is_active)->toBeFalse()
            ->and(Password::broker('admins')->tokenExists($staff, $token))->toBeFalse();

        $this->actingAs(staffMember(), 'admin')->post("/admin/users/{$staff->id}/activate")
            ->assertSessionHas('flash.success', 'Akun Rina diaktifkan lagi.');
        expect(AdminUser::findOrFail($staff->id)->is_active)->toBeTrue();
    });

    it('does not let an admin deactivate themselves or reset their own 2FA here', function (string $action) {
        $owner = staffMember();

        $this->actingAs($owner, 'admin')->post("/admin/users/{$owner->id}/{$action}")->assertSessionHasErrors('user');

        $owner = AdminUser::findOrFail($owner->id);
        expect($owner->is_active)->toBeTrue()->and($owner->two_factor_confirmed_at)->not->toBeNull();
    })->with(['deactivate', 'reset-two-factor']);

    it('refuses a change by someone who lost their own access a moment earlier, so one super admin always remains', function (Closure $loseAccess) {
        [$first, $second] = [staffMember(), staffMember()];
        $loseAccess(AdminUser::findOrFail($second->id));

        // $second masih memegang model lama, seperti dua klik yang terjadi bersamaan.
        expect(fn () => app(AdminUserEditor::class)->deactivate($first, $second->id))->toThrow(AdminChangeNotAllowed::class)
            ->and(fn () => app(AdminUserEditor::class)->update($first, $second->id, 'X', 'x@example.test', AdminRole::OrderAdmin))->toThrow(AdminChangeNotAllowed::class)
            ->and(AdminUser::findOrFail($first->id)->is_active)->toBeTrue()
            ->and(AdminUser::findOrFail($first->id)->getRoleNames()->all())->toBe(['super-admin']);
    })->with([
        'deactivated' => [fn (AdminUser $admin) => $admin->update(['is_active' => false])],
        'demoted' => [fn (AdminUser $admin) => $admin->syncRoles(['order-admin'])],
    ]);

    it('resets 2FA for staff who lost their phone', function () {
        $staff = staffMember(AdminRole::OrderAdmin, ['name' => 'Rina']);

        $this->actingAs(staffMember(), 'admin')->post("/admin/users/{$staff->id}/reset-two-factor")
            ->assertSessionHas('flash.success', '2FA Rina direset. Saat masuk berikutnya, Rina memasang 2FA lagi.');

        $staff = AdminUser::findOrFail($staff->id);
        expect($staff->two_factor_secret)->toBeNull()
            ->and($staff->two_factor_recovery_codes)->toBeNull()
            ->and($staff->two_factor_confirmed_at)->toBeNull();
    });

    it('sends the password link again, but not to a closed account', function () {
        $staff = staffMember(AdminRole::OrderAdmin, ['email' => 'rina@example.test']);
        $this->actingAs(staffMember(), 'admin')->post("/admin/users/{$staff->id}/invite")
            ->assertSessionHas('flash.success', 'Link kata sandi dikirim ke rina@example.test.');
        Notification::assertSentToTimes($staff, SetAdminPassword::class, 1);

        $closed = staffMember(AdminRole::OrderAdmin, ['is_active' => false]);
        $this->actingAs(staffMember(), 'admin')->post("/admin/users/{$closed->id}/invite")->assertSessionHasErrors('user');
        Notification::assertNotSentTo($closed, SetAdminPassword::class);
    });
});

describe('audit log (FR-20)', function () {
    it('records who changed whose role', function () {
        $owner = staffMember();
        $staff = staffMember(AdminRole::OrderAdmin, ['name' => 'Rina', 'email' => 'rina@example.test']);

        $this->actingAs($owner, 'admin')->put("/admin/users/{$staff->id}", staffInput(['role' => 'super-admin']));

        $log = ActivityLog::sole();
        expect($log->only(['event', 'causer_id', 'subject_type', 'subject_id']))
            ->toBe(['event' => 'admin.users.update', 'causer_id' => $owner->id, 'subject_type' => 'admin', 'subject_id' => (string) $staff->id])
            ->and($log->properties['changes'])->toEqual([[
                'subject_type' => 'admin', 'subject_id' => (string) $staff->id, 'label' => 'Rina',
                'fields' => ['role' => ['from' => 'Admin Order/CS', 'to' => 'Super Admin']],
            ]]);
    });

    it('records new, closed, and reset accounts', function () {
        $owner = staffMember();
        $this->actingAs($owner, 'admin')->post('/admin/users', staffInput());
        $rina = AdminUser::where('email', 'rina@example.test')->sole();
        $this->actingAs($owner, 'admin')->post("/admin/users/{$rina->id}/deactivate");

        $changes = ActivityLog::query()->orderBy('id')->get()->map(fn (ActivityLog $log) => $log->properties['changes'][0]['fields'])->all();
        expect($changes[0]['role'])->toEqual(['from' => null, 'to' => 'Admin Order/CS'])
            ->and($changes[1])->toEqual(['is_active' => ['from' => true, 'to' => false]]);
    });
});
