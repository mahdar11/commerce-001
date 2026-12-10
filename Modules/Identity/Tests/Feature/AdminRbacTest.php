<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(fn () => $this->seed(AdminRbacSeeder::class));

it('seeds the four admin roles of the FSD permission matrix', function () {
    expect(Role::where('guard_name', 'admin')->pluck('name')->sort()->values()->all())
        ->toBe(['catalog-admin', 'order-admin', 'super-admin', 'warehouse-staff']);
});

it('gives super admin every permission', function () {
    $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->create();

    expect($admin->getAllPermissions())->toHaveCount(count(AdminPermission::cases()));
});

it('keeps voucher management away from the catalog admin (AC-09 prerequisite)', function () {
    $admin = AdminUser::factory()->withRole(AdminRole::CatalogAdmin)->create();

    expect($admin->hasPermissionTo(AdminPermission::VouchersManage->value, 'admin'))->toBeFalse();
});

it('lets warehouse staff into the admin dashboard', function () {
    $admin = AdminUser::factory()->withRole(AdminRole::WarehouseStaff)->withTwoFactorConfirmed()->create();

    $this->actingAs($admin, 'admin')
        ->get('/admin')
        ->assertOk();
});

it('returns 403 to an admin who has no admin.access permission', function () {
    $admin = AdminUser::factory()->withTwoFactorConfirmed()->create();

    $this->actingAs($admin, 'admin')
        ->get('/admin')
        ->assertForbidden();
});
