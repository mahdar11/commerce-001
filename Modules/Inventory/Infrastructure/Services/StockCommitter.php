<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use LogicException;
use Modules\Inventory\Domain\Contracts\CommitsOrderReservations;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;
use Modules\Inventory\Infrastructure\Models\StockReservation;

/** Urutan kunci sama dengan StockReserver/StockReleaser: baris stok dulu (urut variant_id). */
final class StockCommitter implements CommitsOrderReservations
{
    public function commitForOrder(int $orderId): int
    {
        return DB::transaction(function () use ($orderId): int {
            $active = fn () => StockReservation::query()->where('order_id', $orderId)->where('status', 'active');

            $variantIds = $active()->orderBy('variant_id')->pluck('variant_id')->all();

            if ($variantIds === []) {
                return 0;
            }

            $stocks = InventoryStock::query()
                ->whereIn('variant_id', $variantIds)
                ->orderBy('variant_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('variant_id');

            $reservations = $active()->orderBy('variant_id')->lockForUpdate()->get();

            foreach ($reservations as $reservation) {
                $stock = $stocks->get($reservation->variant_id);

                if (! $stock instanceof InventoryStock) {
                    throw new LogicException("Reservasi {$reservation->id} tanpa baris stok.");
                }

                InventoryStock::query()->whereKey($stock->variant_id)->update([
                    'on_hand' => DB::raw('on_hand - '.$reservation->qty),
                    'reserved' => DB::raw('reserved - '.$reservation->qty),
                    'version' => DB::raw('version + 1'),
                    'updated_at' => now(),
                ]);
                $reservation->update(['status' => 'committed']);

                StockMovement::create([
                    'variant_id' => $reservation->variant_id,
                    'type' => 'out',
                    'qty' => $reservation->qty,
                    'reference_type' => 'order',
                    'reference_id' => $orderId,
                ]);
            }

            return $reservations->count();
        });
    }
}
