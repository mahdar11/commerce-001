<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Modules\Customer\Domain\Contracts\AccountDeletionBlocker;
use Modules\Customer\Domain\Events\CustomerDeleted;
use Modules\Customer\Domain\Exceptions\AccountCannotBeDeleted;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Customer\Infrastructure\Models\ResellerApplication;
use Modules\Customer\Infrastructure\Models\WishlistItem;
use Modules\Customer\Infrastructure\Notifications\AccountDeleted;
use Modules\Customer\Infrastructure\Notifications\AccountDeletionScheduled;
use Modules\Customer\Infrastructure\Notifications\ConfirmAccountDeletion;

/**
 * Hapus akun oleh pembeli sendiri (NFR-10, hak hapus UU PDP). Akun dinonaktifkan selama masa tunggu
 * dan bisa dibatalkan; setelah itu data pribadi dihapus permanen, bukan soft delete. Baris customers
 * hanya dianonimkan karena dirujuk pesanan, yang disimpan untuk pembukuan. Email dan akun Google
 * lama boleh dipakai mendaftar lagi.
 */
final class AccountDeletion
{
    public const GRACE_DAYS = 3;

    /** @param iterable<AccountDeletionBlocker> $blockers */
    public function __construct(private readonly iterable $blockers) {}

    /** @return list<string> alasan akun belum bisa dihapus; kosong = boleh */
    public function blockers(int $customerId): array
    {
        $reasons = [];
        foreach ($this->blockers as $blocker) {
            $reason = $blocker->reason($customerId);
            if ($reason !== null) {
                $reasons[] = $reason;
            }
        }

        return $reasons;
    }

    /** @throws AccountCannotBeDeleted */
    public function sendConfirmation(Customer $customer): void
    {
        $this->ensureAllowed($customer->id);

        $customer->notify(new ConfirmAccountDeletion);
    }

    /**
     * Memulai masa tunggu. Permintaan kedua tidak menggeser waktunya.
     *
     * @throws AccountCannotBeDeleted
     */
    public function schedule(int $customerId): Customer
    {
        $customer = DB::transaction(function () use ($customerId): Customer {
            // Mengunci baris ini juga menahan checkout yang sedang berjalan (foreign key orders),
            // jadi pesanan yang baru masuk pasti terlihat oleh pemeriksaan di bawah.
            $customer = Customer::query()->whereKey($customerId)->lockForUpdate()->firstOrFail();
            $this->ensureAllowed($customer->id);
            $customer->deletion_scheduled_at ??= Carbon::now()->addDays(self::GRACE_DAYS);
            $customer->save();

            return $customer;
        });

        $customer->notify(new AccountDeletionScheduled);

        return $customer;
    }

    /** True bila ada penghapusan yang dibatalkan. */
    public function cancel(int $customerId): bool
    {
        // Satu UPDATE: bila penghapusan sedang berjalan, menunggu kuncinya lalu tidak menemukan baris.
        return Customer::query()->whereKey($customerId)->whereNotNull('deletion_scheduled_at')->update(['deletion_scheduled_at' => null]) > 0;
    }

    /**
     * Menghapus akun yang masa tunggunya habis; false bila sudah dibatalkan atau belum waktunya.
     *
     * @throws AccountCannotBeDeleted
     */
    public function deleteIfDue(int $customerId): bool
    {
        $email = DB::transaction(function () use ($customerId): ?string {
            $customer = Customer::query()->whereKey($customerId)->lockForUpdate()->first();
            if ($customer?->deletion_scheduled_at === null || $customer->deletion_scheduled_at->isFuture()) {
                return null;
            }
            $this->ensureAllowed($customer->id);

            $email = $customer->email;
            CustomerAddress::query()->where('customer_id', $customer->id)->delete();
            WishlistItem::query()->where('customer_id', $customer->id)->delete();
            ResellerApplication::query()->where('customer_id', $customer->id)->delete();
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            event(new CustomerDeleted($customer->id));

            $customer->forceFill([
                'name' => 'Akun dihapus',
                'email' => "deleted-{$customer->ulid}@deleted.invalid",
                'phone' => null,
                'google_id' => null,
                'email_verified_at' => null,
                'deletion_scheduled_at' => null,
                'password' => Str::password(64),
                'remember_token' => Str::random(60),
            ])->save();
            $customer->delete();

            return $email;
        });

        if ($email === null) {
            return false;
        }
        Notification::route('mail', $email)->notify(new AccountDeleted);

        return true;
    }

    private function ensureAllowed(int $customerId): void
    {
        $reasons = $this->blockers($customerId);

        if ($reasons !== []) {
            throw AccountCannotBeDeleted::because($reasons);
        }
    }
}
