<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Customer\Domain\Contracts\Exceptions\WishlistFull;
use Modules\Customer\Domain\Contracts\Wishlists;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\WishlistItem;

final class EloquentWishlists implements Wishlists
{
    public function productIds(int $customerId): array
    {
        return array_values(WishlistItem::query()
            ->where('customer_id', $customerId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->pluck('product_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    public function has(int $customerId, int $productId): bool
    {
        return WishlistItem::query()->where('customer_id', $customerId)->where('product_id', $productId)->exists();
    }

    public function add(int $customerId, int $productId): bool
    {
        return DB::transaction(function () use ($customerId, $productId): bool {
            // Kunci baris pembeli: dua tap bersamaan tidak bisa melewati batas.
            Customer::query()->whereKey($customerId)->lockForUpdate()->first(['id']);

            if ($this->has($customerId, $productId)) {
                return false;
            }
            if ($this->count($customerId) >= self::LIMIT) {
                throw WishlistFull::make();
            }

            WishlistItem::query()->create(['customer_id' => $customerId, 'product_id' => $productId]);

            return true;
        });
    }

    public function remove(int $customerId, int $productId): void
    {
        WishlistItem::query()->where('customer_id', $customerId)->where('product_id', $productId)->delete();
    }

    public function count(int $customerId): int
    {
        return WishlistItem::query()->where('customer_id', $customerId)->count();
    }
}
