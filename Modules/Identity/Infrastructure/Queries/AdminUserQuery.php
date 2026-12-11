<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Queries;

use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

/** Data halaman akun admin. Hanya field yang ditampilkan; hash dan rahasia 2FA tidak pernah ikut (T12). */
final class AdminUserQuery
{
    private const STATUS_LABELS = [
        'active' => 'Aktif',
        'invited' => 'Belum pernah masuk',
        'no_two_factor' => '2FA belum dipasang',
        'inactive' => 'Nonaktif',
    ];

    /** @return list<array{id: int, name: string, email: string, role: string|null, role_label: string|null, status: string, status_label: string, last_login_at: string|null, is_self: bool}> */
    public function all(int $actorId): array
    {
        $rows = [];
        foreach (AdminUser::query()->with('roles')->orderByDesc('is_active')->orderBy('name')->orderBy('id')->get() as $admin) {
            $status = $this->status($admin);
            $rows[] = [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role()?->value,
                'role_label' => $admin->role()?->label(),
                'status' => $status,
                'status_label' => self::STATUS_LABELS[$status],
                'last_login_at' => $admin->last_login_at?->toIso8601String(),
                'is_self' => $admin->id === $actorId,
            ];
        }

        return $rows;
    }

    /** @return array{id: int, name: string, email: string, role: string|null, is_active: bool, has_two_factor: bool, is_self: bool} */
    public function forEdit(AdminUser $admin, int $actorId): array
    {
        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role()?->value,
            'is_active' => $admin->is_active,
            'has_two_factor' => $admin->two_factor_confirmed_at !== null,
            'is_self' => $admin->id === $actorId,
        ];
    }

    /** @return list<array{value: string, label: string, summary: string}> */
    public function roles(): array
    {
        return array_map(
            fn (AdminRole $role): array => ['value' => $role->value, 'label' => $role->label(), 'summary' => $role->summary()],
            AdminRole::cases(),
        );
    }

    /** @return key-of<self::STATUS_LABELS> */
    private function status(AdminUser $admin): string
    {
        return match (true) {
            ! $admin->is_active => 'inactive',
            $admin->two_factor_confirmed_at !== null => 'active',
            $admin->last_login_at === null => 'invited',
            default => 'no_two_factor',
        };
    }
}
