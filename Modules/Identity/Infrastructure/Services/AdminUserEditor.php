<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Audit\Domain\Contracts\AuditTrail;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Domain\Exceptions\AdminChangeNotAllowed;
use Modules\Identity\Infrastructure\Models\AdminUser;

/**
 * Menambah dan mengubah akun admin (FR-02). Tidak ada yang bisa mengubah peran atau aksesnya
 * sendiri, dan hak pelaku diperiksa lagi setelah dikunci, jadi selalu tersisa satu Super Admin.
 */
final class AdminUserEditor
{
    public function __construct(
        private readonly AuditTrail $audit,
        private readonly AdminPasswordLinks $links,
    ) {}

    /** Kata sandi acak yang tidak diketahui siapa pun; staf membuat sendiri lewat link email. */
    public function create(string $name, string $email, AdminRole $role): AdminUser
    {
        return DB::transaction(function () use ($name, $email, $role): AdminUser {
            $admin = AdminUser::create(['name' => $name, 'email' => $email, 'password' => Str::password(64), 'is_active' => true]);
            $admin->assignRole($role->value);
            $this->audit->change('admin', $admin->id, $name, ['name' => [null, $name], 'email' => [null, $email], 'role' => [null, $role->label()]]);

            return $admin;
        });
    }

    /** @throws AdminChangeNotAllowed */
    public function update(AdminUser $admin, int $actorId, string $name, string $email, AdminRole $role): void
    {
        $this->change($admin, $actorId, function (AdminUser $current) use ($actorId, $name, $email, $role): void {
            $oldRole = $current->role();
            if ($oldRole !== $role && $current->id === $actorId) {
                throw AdminChangeNotAllowed::ownRole();
            }

            if ($current->email !== $email) {
                // Link lama terikat ke alamat lama, yang mungkin salah ketik.
                $this->links->revoke($current);
            }

            $before = [$current->name, $current->email];
            $current->update(['name' => $name, 'email' => $email]);
            $current->syncRoles([$role->value]);

            $this->audit->change('admin', $current->id, $before[0], [
                'name' => [$before[0], $name],
                'email' => [$before[1], $email],
                'role' => [$oldRole?->label(), $role->label()],
            ]);
        });
    }

    /** @throws AdminChangeNotAllowed */
    public function deactivate(AdminUser $admin, int $actorId): void
    {
        $this->changeAccess($admin, $actorId, function (AdminUser $current): void {
            $this->audit->change('admin', $current->id, $current->name, ['is_active' => [$current->is_active, false]]);
            // remember_token diganti agar cookie "ingat saya" tidak hidup lagi saat akun dibuka kembali.
            $current->forceFill(['is_active' => false, 'remember_token' => Str::random(60)])->save();
            $this->links->revoke($current);
        });
    }

    /** @throws AdminChangeNotAllowed */
    public function activate(AdminUser $admin, int $actorId): void
    {
        $this->changeAccess($admin, $actorId, function (AdminUser $current): void {
            $this->audit->change('admin', $current->id, $current->name, ['is_active' => [$current->is_active, true]]);
            $current->update(['is_active' => true]);
        });
    }

    /**
     * Untuk staf yang kehilangan ponselnya.
     *
     * @throws AdminChangeNotAllowed
     */
    public function resetTwoFactor(AdminUser $admin, int $actorId): void
    {
        $this->changeAccess($admin, $actorId, function (AdminUser $current): void {
            $this->audit->change('admin', $current->id, $current->name, ['two_factor' => [$current->two_factor_confirmed_at === null ? 'belum terpasang' : 'terpasang', 'direset']]);
            $current->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'remember_token' => Str::random(60),
            ])->save();
        });
    }

    /** @param callable(AdminUser): void $apply */
    private function changeAccess(AdminUser $admin, int $actorId, callable $apply): void
    {
        if ($admin->id === $actorId) {
            throw AdminChangeNotAllowed::ownAccess();
        }

        $this->change($admin, $actorId, $apply);
    }

    /** @param callable(AdminUser): void $apply */
    private function change(AdminUser $admin, int $actorId, callable $apply): void
    {
        DB::transaction(function () use ($admin, $actorId, $apply): void {
            // Kedua akun dikunci dengan urutan tetap: dua Super Admin yang saling mencabut akses tidak bisa berhasil berdua.
            $locked = AdminUser::query()->whereKey([$admin->id, $actorId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $actor = $locked->get($actorId);
            if ($actor === null || ! $actor->is_active || ! $actor->hasPermissionTo(AdminPermission::UsersManage->value, 'admin')) {
                throw AdminChangeNotAllowed::actorLostAccess();
            }

            $apply($locked->get($admin->id) ?? throw AdminChangeNotAllowed::actorLostAccess());
        });
    }
}
