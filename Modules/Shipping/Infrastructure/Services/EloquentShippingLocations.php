<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Services;

use Modules\Shipping\Domain\Contracts\LocationSnapshot;
use Modules\Shipping\Domain\Contracts\ShippingLocations;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;

final class EloquentShippingLocations implements ShippingLocations
{
    public function find(int $id): ?LocationSnapshot
    {
        return ShippingLocation::query()->find($id)?->toSnapshot();
    }

    public function labels(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return ShippingLocation::query()->whereIn('id', $ids)->get()
            ->mapWithKeys(fn (ShippingLocation $location) => [$location->id => $location->toSnapshot()->label()])
            ->all();
    }
}
