<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Customer\Domain\Enums\CustomerGroupCode;
use Modules\Customer\Domain\Enums\ResellerApplicationStatus;
use Modules\Customer\Domain\Exceptions\InvalidResellerApplication;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerGroup;
use Modules\Customer\Infrastructure\Models\ResellerApplication;
use Modules\Customer\Infrastructure\Notifications\ResellerApplicationReviewed;

/**
 * Alur akun reseller (FSD §12). Grup harga pembeli hanya berubah di sini, setelah keputusan admin.
 */
final class ResellerApplications
{
    public function __construct(private readonly Config $config) {}

    /**
     * Kapan pembeli boleh mengajukan; null bila sekarang boleh.
     *
     * @throws InvalidResellerApplication bila tidak akan pernah boleh dalam keadaan sekarang
     */
    public function reapplyFrom(Customer $customer): ?Carbon
    {
        if ($customer->group() === CustomerGroupCode::Reseller) {
            throw InvalidResellerApplication::alreadyReseller();
        }

        $latest = $this->latestFor($customer);

        if ($latest?->status === ResellerApplicationStatus::Pending->value) {
            throw InvalidResellerApplication::stillPending();
        }

        if ($latest !== null && in_array($latest->status, [ResellerApplicationStatus::Rejected->value, ResellerApplicationStatus::Revoked->value], true)) {
            $from = ($latest->reviewed_at ?? $latest->created_at)->copy()->addDays((int) $this->config->get('customer.reseller.reapply_after_days'));

            return $from->isFuture() ? $from : null;
        }

        return null;
    }

    /**
     * @param  array{store_name: string, city: string, store_url: string|null, monthly_estimate: int|null}  $data
     */
    public function submit(Customer $customer, array $data): ResellerApplication
    {
        return DB::transaction(function () use ($customer, $data): ResellerApplication {
            // Kunci pembeli agar dua kiriman bersamaan tidak lolos pemeriksaan jeda.
            Customer::query()->whereKey($customer->id)->lockForUpdate()->first();

            $from = $this->reapplyFrom($customer);
            if ($from !== null) {
                throw InvalidResellerApplication::tooSoon($from);
            }

            $application = new ResellerApplication($data);
            $application->customer_id = $customer->id;
            $application->status = ResellerApplicationStatus::Pending->value;
            $application->save();

            return $application;
        });
    }

    public function approve(ResellerApplication $application, int $adminId): void
    {
        $this->review($application, ResellerApplicationStatus::Approved, $adminId, null, CustomerGroupCode::Reseller);
    }

    public function reject(ResellerApplication $application, int $adminId, string $note): void
    {
        $this->review($application, ResellerApplicationStatus::Rejected, $adminId, $note, null);
    }

    public function revoke(ResellerApplication $application, int $adminId, string $note): void
    {
        $this->review($application, ResellerApplicationStatus::Revoked, $adminId, $note, CustomerGroupCode::Retail);
    }

    public function latestFor(Customer $customer): ?ResellerApplication
    {
        return ResellerApplication::query()->where('customer_id', $customer->id)->latest('id')->first();
    }

    private function review(
        ResellerApplication $application,
        ResellerApplicationStatus $to,
        int $adminId,
        ?string $note,
        ?CustomerGroupCode $group,
    ): void {
        DB::transaction(function () use ($application, $to, $adminId, $note, $group): void {
            $locked = ResellerApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            $from = ResellerApplicationStatus::from($locked->status);

            if (! $from->canBecome($to)) {
                throw InvalidResellerApplication::cannotMove($from, $to);
            }

            $locked->forceFill([
                'status' => $to->value,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
                'note' => $note,
            ])->save();

            if ($group !== null) {
                Customer::query()->whereKey($locked->customer_id)->update(['customer_group_id' => CustomerGroup::idFor($group)]);
            }

            $application->setRawAttributes($locked->getAttributes(), true);
        });

        $application->customer->notify(new ResellerApplicationReviewed($to, $note));
    }
}
