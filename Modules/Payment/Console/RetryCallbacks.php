<?php

declare(strict_types=1);

namespace Modules\Payment\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Container\Container;
use Modules\Payment\Infrastructure\Jobs\ProcessXenditInvoiceCallback;
use Modules\Payment\Infrastructure\Models\PaymentWebhookLog;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Jaring pengaman callback sah yang job-nya hilang atau gagal: Xendit menganggapnya sudah diterima,
 * jadi tidak mengirim ulang. Dijalankan langsung tanpa queue, karena queue bisa jadi penyebabnya.
 */
final class RetryCallbacks extends Command
{
    private const MIN_AGE_MINUTES = 5;

    private const MAX_AGE_DAYS = 3;

    private const PER_RUN = 50;

    protected $signature = 'payments:retry-callbacks';

    protected $description = 'Proses ulang callback pembayaran yang belum selesai';

    public function handle(Container $container, LoggerInterface $log): int
    {
        $ids = PaymentWebhookLog::query()
            ->where('token_valid', true)
            ->whereNull('processed_at')
            ->whereBetween('created_at', [now()->subDays(self::MAX_AGE_DAYS), now()->subMinutes(self::MIN_AGE_MINUTES)])
            ->orderBy('id')
            ->limit(self::PER_RUN)
            ->pluck('id');

        foreach ($ids as $id) {
            try {
                $container->call([new ProcessXenditInvoiceCallback($id), 'handle']);
            } catch (Throwable $e) {
                $log->warning('Callback Xendit belum bisa diproses ulang', ['log_id' => $id, 'reason' => $e::class]);
            }
        }

        $this->info("{$ids->count()} callback dicoba lagi.");

        return self::SUCCESS;
    }
}
