<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Inventory\Domain\Contracts\ReleasesOrderReservations;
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

it('releases the active reservations of one order, only once (FSD §7)', function () {
    $variant = ProductVariant::factory()->create();
    InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => 5, 'reserved' => 0]);
    app(ReservesStock::class)->reserve(40, [new StockLine($variant->id, 2)], Carbon::now()->addHour());
    app(ReservesStock::class)->reserve(41, [new StockLine($variant->id, 1)], Carbon::now()->addHour());
    $releaser = app(ReleasesOrderReservations::class);

    expect($releaser->releaseForOrder(40))->toBe(1)
        ->and($releaser->releaseForOrder(40))->toBe(0)
        ->and(InventoryStock::find($variant->id)->reserved)->toBe(1)
        ->and(StockReservation::where('order_id', 40)->value('status'))->toBe('released')
        ->and(StockReservation::where('order_id', 41)->value('status'))->toBe('active')
        ->and(StockMovement::where('type', 'release')->where('reference_id', 40)->sum('qty'))->toBe(2);
});
