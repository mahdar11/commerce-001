<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Services;

use Modules\Identity\Domain\Contracts\AdminDirectory;
use Modules\Identity\Infrastructure\Models\AdminUser;

final class EloquentAdminDirectory implements AdminDirectory
{
    public function names(array $adminIds): array
    {
        if ($adminIds === []) {
            return [];
        }

        $names = [];
        foreach (AdminUser::query()->whereIn('id', $adminIds)->get(['id', 'name']) as $admin) {
            $names[$admin->id] = $admin->name;
        }

        return $names;
    }
}
