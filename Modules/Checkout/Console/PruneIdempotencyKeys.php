<?php

declare(strict_types=1);

namespace Modules\Checkout\Console;

use Illuminate\Console\Command;
use Modules\Checkout\Infrastructure\Idempotency\IdempotencyKeys;

final class PruneIdempotencyKeys extends Command
{
    protected $signature = 'checkout:prune-idempotency-keys';

    protected $description = 'Hapus Idempotency-Key yang sudah lewat 24 jam';

    public function handle(IdempotencyKeys $keys): int
    {
        $this->info($keys->pruneExpired().' kunci dihapus.');

        return self::SUCCESS;
    }
}
