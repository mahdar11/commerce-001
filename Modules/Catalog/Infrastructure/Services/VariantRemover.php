<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Domain\Events\VariantRemoved;
use Modules\Catalog\Domain\Exceptions\VariantCannotBeRemoved;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Inventory\Domain\Contracts\StockAvailability;

/**
 * Menghapus varian yang salah dibuat selagi produk masih draf. Produk draf belum pernah tampil
 * di toko, jadi variannya belum mungkin dipesan atau masuk keranjang. Soft delete (ERD): SKU
 * tetap tercatat, dan generator memulihkannya bila kombinasi yang sama dibuat lagi.
 */
final class VariantRemover
{
    public function __construct(
        private readonly Dispatcher $events,
        private readonly StockAvailability $stock,
    ) {}

    public function remove(int $variantId): ProductVariant
    {
        return DB::transaction(function () use ($variantId): ProductVariant {
            $variant = ProductVariant::query()->findOrFail($variantId);
            // Kunci produk seperti generator, agar status tidak berubah menjadi aktif di tengah jalan.
            $product = Product::query()->lockForUpdate()->findOrFail($variant->product_id);

            if ($product->status !== ProductStatus::Draft->value) {
                throw VariantCannotBeRemoved::productNotDraft();
            }

            $stock = $this->stock->availableFor([$variant->id])[$variant->id] ?? 0;

            if ($stock > 0) {
                throw VariantCannotBeRemoved::hasStock($variant->sku, $stock);
            }

            // Foto khusus varian ini menjadi foto untuk semua varian, bukan ikut hilang.
            ProductImage::query()->where('variant_id', $variant->id)->update(['variant_id' => null]);
            $variant->delete();

            $this->events->dispatch(new VariantRemoved($product->id, $variant->id));

            return $variant;
        });
    }
}
