<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Google;

use Laravel\Socialite\Contracts\User;

/** Klaim yang dipakai dari akun Google; `subject` (sub) adalah id tetap, email bisa berubah. */
final readonly class GoogleProfile
{
    public function __construct(
        public string $subject,
        public string $email,
        public bool $emailVerified,
        public string $name,
    ) {}

    public static function fromSocialite(User $user): self
    {
        $raw = method_exists($user, 'getRaw') ? $user->getRaw() : [];
        $verified = is_array($raw) ? ($raw['email_verified'] ?? false) : false;

        return new self(
            subject: trim((string) $user->getId()),
            email: trim((string) $user->getEmail()),
            // Google mengirim boolean; beberapa endpoint lama mengirim string "true".
            emailVerified: $verified === true || $verified === 'true',
            name: trim((string) $user->getName()),
        );
    }
}
