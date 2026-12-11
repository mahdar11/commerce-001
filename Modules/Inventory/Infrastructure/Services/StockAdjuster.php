<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Audit\Domain\Contracts\AuditTrail;
use Modules\Inventory\Domain\Contracts\AdjustsStock;
use Modules\Inventory\Domain\Contracts\Exceptions\StockAdjustmentRejected;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;

final class StockAdjuster implements AdjustsStock
{
    public function __construct(private readonly AuditTrail $audit) {}

    public function setCounted(int $variantId, int $counted, int $expectedOnHand, string $reason, int $adminId): int
    {
        if ($counted < 0) {
            throw StockAdjustmentRejected::negative();
        }

        return DB::transaction(function () use ($variantId, $counted, $expectedOnHand, $reason, $adminId): int {
            $stock = InventoryStock::query()->where('variant_id', $variantId)->lockForUpdate()->firstOrFail();

            // Pembayaran atau stok masuk lain bisa terjadi selagi admin menghitung.
            if ($stock->on_hand !== $expectedOnHand) {
                throw StockAdjustmentRejected::changedSinceOpened($stock->on_hand);
            }
            // DB juga menjaga reserved <= on_hand; pesan ini menjelaskan alasannya ke admin.
            if ($counted < $stock->reserved) {
                throw StockAdjustmentRejected::belowReserved($stock->reserved);
            }

            $delta = $counted - $stock->on_hand;
            if ($delta === 0) {
                throw StockAdjustmentRejected::unchanged();
            }

            $before = $stock->on_hand;
            $stock->update(['on_hand' => $counted, 'version' => $stock->version + 1]);
            $this->audit->change('variant', $variantId, null, ['on_hand' => [$before, $counted]]);
            StockMovement::create([
                'variant_id' => $variantId,
                'type' => 'adjust',
                'qty' => $delta,
                'note' => mb_substr($reason, 0, 255),
                'reference_type' => StockMovement::REFERENCE_ADMIN,
                'reference_id' => $adminId,
            ]);

            return $delta;
        });
    }
}
