<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Domain\Exceptions\InvalidStatusTransition;
use Modules\Catalog\Infrastructure\Models\Product;

/**
 * Menghentikan penjualan produk aktif (status `archived`, tampil sebagai "Nonaktif"). Produk hilang
 * dari toko, pencarian, dan keranjang (VariantSnapshot::purchasable), tetapi data, varian, stok, dan
 * fotonya tetap ada sehingga bisa diaktifkan lagi lewat ProductActivator. Pesanan yang sudah dibuat
 * tidak terpengaruh.
 */
final class ProductDeactivator
{
    public function deactivate(int $productId): void
    {
        DB::transaction(function () use ($productId): void {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);
            $current = ProductStatus::from($product->status);

            if (! $current->canTransitionTo(ProductStatus::Archived)) {
                throw new InvalidStatusTransition($current, ProductStatus::Archived);
            }

            $product->status = ProductStatus::Archived->value;
            $product->save();
        });
    }
}
