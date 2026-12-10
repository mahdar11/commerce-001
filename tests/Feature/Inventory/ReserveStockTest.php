<?php

declare(strict_types=1);

use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Inventory\Domain\Contracts\Exceptions\InsufficientStock;
use Modules\Inventory\Domain\Contracts\ReservesStock;
use Modules\Inventory\Domain\Contracts\StockLine;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockReservation;

it('reserves stock and rejects when available stock is insufficient (AC-01)', function () {
    $variant = ProductVariant::factory()->create();
    InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => 1, 'reserved' => 0]);

    $reserver = app(ReservesStock::class);
    $expiresAt = now()->addHour();

    $reserver->reserve(10, [new StockLine($variant->id, 1)], $expiresAt);

    expect(fn () => $reserver->reserve(11, [new StockLine($variant->id, 1)], $expiresAt))
        ->toThrow(InsufficientStock::class);

    $stock = InventoryStock::find($variant->id);
    expect($stock->reserved)->toBe(1)
        ->and($stock->on_hand)->toBe(1)
        ->and(StockReservation::where('order_id', 11)->exists())->toBeFalse();
});

it('rolls back every line when one line has insufficient stock', function () {
    $ok = ProductVariant::factory()->create();
    $short = ProductVariant::factory()->create();
    InventoryStock::create(['variant_id' => $ok->id, 'on_hand' => 5, 'reserved' => 0]);
    InventoryStock::create(['variant_id' => $short->id, 'on_hand' => 1, 'reserved' => 0]);

    $reserver = app(ReservesStock::class);

    expect(fn () => $reserver->reserve(20, [
        new StockLine($ok->id, 2),
        new StockLine($short->id, 3),
    ], now()->addHour()))->toThrow(InsufficientStock::class);

    expect(InventoryStock::find($ok->id)->reserved)->toBe(0)
        ->and(StockReservation::where('order_id', 20)->count())->toBe(0);
});
