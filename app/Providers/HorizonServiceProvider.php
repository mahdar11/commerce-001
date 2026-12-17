<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Http\Request;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Infrastructure\Models\AdminUser;

/**
 * Dasbor antrean di /admin/horizon. Login dan 2FA dijaga middleware di config/horizon.php.
 * Isi job memuat data pembeli, jadi izinnya sama di semua environment, termasuk local.
 */
class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    protected function authorization(): void
    {
        Horizon::auth(function (Request $request): bool {
            $admin = $request->user('admin');

            return $admin instanceof AdminUser && $admin->hasPermissionTo(AdminPermission::IntegrationsManage->value, 'admin');
        });
    }
}
