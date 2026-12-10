<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts;

final readonly class CustomerProfile
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
    ) {}
}
