<?php

declare(strict_types=1);

namespace Modules\Identity\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Domain\Enums\AdminRole;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menanam permission dan role admin (FR-02). Aman dijalankan berulang.
 */
final class AdminRbacSeeder extends Seeder
{
    private const GUARD = 'admin';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AdminPermission::cases() as $permission) {
            Permission::firstOrCreate(['name' => $permission->value, 'guard_name' => self::GUARD]);
        }

        foreach (AdminRole::cases() as $adminRole) {
            $role = Role::firstOrCreate(['name' => $adminRole->value, 'guard_name' => self::GUARD]);
            $role->syncPermissions(array_map(
                fn (AdminPermission $permission) => $permission->value,
                $adminRole->permissions(),
            ));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
