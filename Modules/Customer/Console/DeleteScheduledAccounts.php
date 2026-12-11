<?php

declare(strict_types=1);

namespace Modules\Customer\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Customer\Domain\Exceptions\AccountCannotBeDeleted;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Services\AccountDeletion;
use Throwable;

/** Hapus akun yang masa tunggunya habis (NFR-10). Satu akun yang gagal tidak menahan akun lain. */
final class DeleteScheduledAccounts extends Command
{
    protected $signature = 'customers:delete-scheduled';

    protected $description = 'Hapus akun pembeli yang masa tunggu penghapusannya sudah habis';

    public function handle(AccountDeletion $deletion): int
    {
        $deleted = 0;

        Customer::query()->where('deletion_scheduled_at', '<=', now())->eachById(function (Customer $customer) use ($deletion, &$deleted): void {
            try {
                if ($deletion->deleteIfDue($customer->id)) {
                    $deleted++;
                }
            } catch (AccountCannotBeDeleted $e) {
                // Dicoba lagi pada jadwal berikutnya; perlu ditangani admin bila terus berulang.
                Log::warning('Penghapusan akun tertunda.', ['customer_id' => $customer->id, 'reason' => $e->getMessage()]);
            } catch (Throwable $e) {
                report($e);
            }
        });

        $this->info("{$deleted} akun dihapus.");

        return self::SUCCESS;
    }
}
