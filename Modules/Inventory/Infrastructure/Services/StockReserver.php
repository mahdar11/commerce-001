<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Domain\Contracts\Exceptions\InsufficientStock;
use Modules\Inventory\Domain\Contracts\ReservesStock;
use Modules\Inventory\Domain\Contracts\StockLine;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;
use Modules\Inventory\Infrastructure\Models\StockReservation;

/**
 * Reservasi stok atomik (AC-01): kunci baris stok urut variant_id, cek available,
 * lalu tambah reserved. Semua dalam satu transaksi: satu baris gagal = tidak ada yang tertulis.
 */
final class StockReserver implements ReservesStock
{
    public function reserve(int $orderId, array $lines, Carbon $expiresAt): void
    {
        DB::transaction(function () use ($orderId, $lines, $expiresAt): void {
            // Gabungkan qty per varian (satu order = satu reservasi per varian, UNIQUE order_id+variant_id).
            $needed = collect($lines)
                ->groupBy(fn (StockLine $line) => $line->variantId)
                ->map(fn ($group) => (int) $group->sum(fn (StockLine $line) => $line->qty))
                ->sortKeys();

            $stocks = InventoryStock::query()
                ->whereIn('variant_id', $needed->keys()->all())
                ->orderBy('variant_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('variant_id');

            // Validasi semua baris dulu; baru menulis.
            $plan = [];
            foreach ($needed as $variantId => $qty) {
                $stock = $stocks->get($variantId);

                if (! $stock instanceof InventoryStock || $stock->available() < $qty) {
                    throw new InsufficientStock($variantId);
                }

                $plan[] = [$stock, $variantId, $qty];
            }

            foreach ($plan as [$stock, $variantId, $qty]) {
                $stock->increment('reserved', $qty, ['version' => DB::raw('version + 1')]);

                StockReservation::create([
                    'order_id' => $orderId,
                    'variant_id' => $variantId,
                    'qty' => $qty,
                    'status' => 'active',
                    'expires_at' => $expiresAt,
                ]);

                StockMovement::create([
                    'variant_id' => $variantId,
                    'type' => 'reserve',
                    'qty' => $qty,
                    'reference_type' => 'order',
                    'reference_id' => $orderId,
                ]);
            }
        });
    }
}
