<?php

declare(strict_types=1);

namespace Modules\Identity\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

/**
 * @extends Factory<AdminUser>
 */
final class AdminUserFactory extends Factory
{
    /** Secret TOTP uji; hanya dipakai di test. */
    public const TEST_TOTP_SECRET = 'JBSWY3DPEHPK3PXP';

    protected $model = AdminUser::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'is_active' => true,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'last_login_at' => null,
            'remember_token' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function withTwoFactorConfirmed(string $secret = self::TEST_TOTP_SECRET): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-test'], JSON_THROW_ON_ERROR)),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function withRole(AdminRole $role): static
    {
        return $this->afterCreating(fn (AdminUser $admin) => $admin->assignRole($role->value));
    }
}
