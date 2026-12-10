<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;
use Modules\Inventory\Domain\Contracts\ReleasesExpiredReservations;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;
use Modules\Inventory\Infrastructure\Models\StockReservation;

/**
 * Urutan kunci sama dengan StockReserver: baris stok dulu (urut variant_id), baru reservasi.
 */
final class StockReleaser implements ReleasesExpiredReservations
{
    public function releaseExpired(Carbon $now): int
    {
        return DB::transaction(function () use ($now): int {
            $variantIds = StockReservation::query()
                ->where('status', 'active')
                ->where('expires_at', '<=', $now)
                ->distinct()
                ->orderBy('variant_id')
                ->pluck('variant_id')
                ->all();

            if ($variantIds === []) {
                return 0;
            }

            $stocks = InventoryStock::query()
                ->whereIn('variant_id', $variantIds)
                ->orderBy('variant_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('variant_id');

            $expired = StockReservation::query()
                ->where('status', 'active')
                ->where('expires_at', '<=', $now)
                ->orderBy('variant_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($expired as $reservation) {
                $stock = $stocks->get($reservation->variant_id);

                if (! $stock instanceof InventoryStock) {
                    throw new LogicException("Reservasi {$reservation->id} tanpa baris stok.");
                }

                $stock->decrement('reserved', $reservation->qty, ['version' => DB::raw('version + 1')]);
                $reservation->update(['status' => 'released']);

                StockMovement::create([
                    'variant_id' => $reservation->variant_id,
                    'type' => 'release',
                    'qty' => $reservation->qty,
                    'reference_type' => 'order',
                    'reference_id' => $reservation->order_id,
                ]);
            }

            return $expired->count();
        });
    }
}
