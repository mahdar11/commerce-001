<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Services;

use LogicException;
use Modules\Customer\Domain\Contracts\PriceGroup;
use Modules\Customer\Domain\Contracts\PriceGroups;
use Modules\Customer\Domain\Enums\CustomerGroupCode;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerGroup;

/**
 * Daftar grup dibaca sekali per request (binding scoped); grup pembeli selalu dibaca ulang
 * agar persetujuan atau pencabutan reseller langsung berlaku.
 */
final class EloquentPriceGroups implements PriceGroups
{
    /** @var array<int, PriceGroup>|null */
    private ?array $groups = null;

    public function forCustomer(?int $customerId): PriceGroup
    {
        if ($customerId === null) {
            return $this->default();
        }

        $groupId = Customer::query()->whereKey($customerId)->value('customer_group_id');

        return $this->all()[(int) $groupId] ?? $this->default();
    }

    public function default(): PriceGroup
    {
        foreach ($this->all() as $group) {
            if ($group->isDefault) {
                return $group;
            }
        }

        throw new LogicException('Grup pelanggan default belum ada.');
    }

    public function reseller(): PriceGroup
    {
        foreach ($this->all() as $group) {
            if ($group->code === CustomerGroupCode::Reseller->value) {
                return $group;
            }
        }

        throw new LogicException('Grup pelanggan reseller belum ada.');
    }

    /** @return array<int, PriceGroup> */
    private function all(): array
    {
        return $this->groups ??= CustomerGroup::query()->orderBy('id')->get()
            ->mapWithKeys(fn (CustomerGroup $group) => [$group->id => new PriceGroup(
                $group->id,
                $group->code,
                $group->name,
                $group->is_default,
            )])
            ->all();
    }
}
