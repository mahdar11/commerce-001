<?php

declare(strict_types=1);

namespace Modules\Payment\Console;

use Illuminate\Console\Command;
use Modules\Payment\Infrastructure\Models\PaymentWebhookLog;

/** Siapa pun bisa mengirim callback bertoken salah; catatannya tidak disimpan selamanya. Callback sah tetap ada. */
final class PruneRejectedCallbacks extends Command
{
    private const KEEP_DAYS = 90;

    protected $signature = 'payments:prune-callbacks';

    protected $description = 'Hapus catatan callback pembayaran bertoken salah yang sudah lama';

    public function handle(): int
    {
        $deleted = PaymentWebhookLog::query()
            ->where('token_valid', false)
            ->where('created_at', '<', now()->subDays(self::KEEP_DAYS))
            ->delete();

        $this->info("{$deleted} catatan dihapus.");

        return self::SUCCESS;
    }
}
