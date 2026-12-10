<?php

declare(strict_types=1);

use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Inventory\Domain\Contracts\ReceivesStock;
use Modules\Inventory\Domain\Contracts\StockAvailability;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;

it('adds physical stock and records an "in" movement in the ledger (FR-07)', function () {
    $variant = sellableVariant(available: 2);

    app(ReceivesStock::class)->receive($variant->id, 10, 'Barang masuk dari konveksi');

    expect(InventoryStock::where('variant_id', $variant->id)->value('on_hand'))->toBe(12)
        ->and(app(StockAvailability::class)->availableFor([$variant->id]))->toBe([$variant->id => 12])
        ->and(StockMovement::where('variant_id', $variant->id)->sole()->only(['type', 'qty', 'note']))
        ->toBe(['type' => 'in', 'qty' => 10, 'note' => 'Barang masuk dari konveksi']);
});

it('creates the stock row when the variant has none yet', function () {
    $variant = ProductVariant::factory()->create();

    app(ReceivesStock::class)->receive($variant->id, 4, 'Stok awal');

    expect(InventoryStock::where('variant_id', $variant->id)->sole()->only(['on_hand', 'reserved']))->toBe(['on_hand' => 4, 'reserved' => 0]);
});

it('refuses zero or negative quantities', function (int $qty) {
    $variant = sellableVariant(available: 2);

    expect(fn () => app(ReceivesStock::class)->receive($variant->id, $qty, 'Salah input'))->toThrow(InvalidArgumentException::class);
    expect(StockMovement::where('variant_id', $variant->id)->count())->toBe(0);
})->with([0, -3]);
