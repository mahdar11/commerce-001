<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Inventory\Domain\Contracts\ReservesStock;
use Modules\Inventory\Domain\Contracts\StockLine;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;
use Modules\Inventory\Infrastructure\Models\StockReservation;

afterEach(fn () => Carbon::setTestNow());

it('releases expired reservations, returns reserved stock, and logs release (AC-02)', function () {
    Carbon::setTestNow('2026-12-10 10:00:00');

    $first = ProductVariant::factory()->create();
    $second = ProductVariant::factory()->create();
    InventoryStock::create(['variant_id' => $first->id, 'on_hand' => 5, 'reserved' => 0]);
    InventoryStock::create(['variant_id' => $second->id, 'on_hand' => 5, 'reserved' => 0]);

    app(ReservesStock::class)->reserve(
        30,
        [new StockLine($first->id, 2), new StockLine($second->id, 2)],
        Carbon::now()->addMinutes(60),
    );

    Carbon::setTestNow('2026-12-10 11:01:00');

    $this->artisan('inventory:release-expired')->assertSuccessful();

    expect(InventoryStock::find($first->id)->reserved)->toBe(0)
        ->and(InventoryStock::find($second->id)->reserved)->toBe(0)
        ->and(StockReservation::where('order_id', 30)->pluck('status')->unique()->all())->toBe(['released'])
        ->and(StockMovement::where('type', 'release')->where('reference_id', 30)->sum('qty'))->toBe(4);
});

it('keeps reservations that have not expired yet', function () {
    Carbon::setTestNow('2026-12-10 10:00:00');

    $variant = ProductVariant::factory()->create();
    InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);

    app(ReservesStock::class)->reserve(31, [new StockLine($variant->id, 2)], Carbon::now()->addMinutes(60));

    Carbon::setTestNow('2026-12-10 10:30:00');

    $this->artisan('inventory:release-expired')->assertSuccessful();

    expect(InventoryStock::find($variant->id)->reserved)->toBe(2)
        ->and(StockReservation::where('order_id', 31)->value('status'))->toBe('active');
});
