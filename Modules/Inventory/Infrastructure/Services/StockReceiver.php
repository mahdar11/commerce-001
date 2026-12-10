<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Inventory\Domain\Contracts\ReceivesStock;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;

final class StockReceiver implements ReceivesStock
{
    public function receive(int $variantId, int $qty, string $note, ?int $adminId = null): int
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException("Jumlah stok masuk harus lebih dari 0, bukan {$qty}.");
        }

        return DB::transaction(function () use ($variantId, $qty, $note, $adminId): int {
            // Baris stok biasanya sudah dibuat saat varian dibuat; bila belum, dibuat di sini.
            InventoryStock::query()->insertOrIgnore(['variant_id' => $variantId, 'on_hand' => 0, 'reserved' => 0]);
            $stock = InventoryStock::query()->where('variant_id', $variantId)->lockForUpdate()->firstOrFail();
            $stock->increment('on_hand', $qty, ['version' => DB::raw('version + 1')]);

            StockMovement::create([
                'variant_id' => $variantId,
                'type' => 'in',
                'qty' => $qty,
                'note' => mb_substr($note, 0, 255),
                'reference_type' => $adminId === null ? null : StockMovement::REFERENCE_ADMIN,
                'reference_id' => $adminId,
            ]);

            return $stock->on_hand;
        });
    }
}
