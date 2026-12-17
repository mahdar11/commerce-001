<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Domain\Exceptions\InvalidProductImage;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;

/**
 * Urutan dan penghapusan foto produk. Upload ada di ProductImageUploader.
 *
 * Setiap perubahan mengunci baris produk lebih dulu, sama seperti upload, supaya dua admin yang
 * bekerja bersamaan tidak menghasilkan sort_order ganda atau produk aktif tanpa foto.
 */
final class ProductImageManager
{
    public function __construct(
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /**
     * @param  list<int>  $orderedIds  semua id foto produk, dari yang tampil pertama
     */
    public function reorder(int $productId, array $orderedIds): void
    {
        DB::transaction(function () use ($productId, $orderedIds): void {
            $this->lockProduct($productId);

            $current = ProductImage::query()->where('product_id', $productId)->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $given = $orderedIds;
            sort($given);

            if ($current !== $given) {
                throw InvalidProductImage::orderMismatch();
            }

            foreach ($orderedIds as $index => $id) {
                ProductImage::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });
    }

    public function delete(ProductImage $image): void
    {
        DB::transaction(function () use ($image): void {
            $product = $this->lockProduct($image->product_id);

            // Produk aktif wajib punya ≥ 1 foto (FSD §2).
            $hasOthers = ProductImage::query()->where('product_id', $product->id)->whereKeyNot($image->id)->exists();

            if ($product->status === ProductStatus::Active->value && ! $hasOthers) {
                throw InvalidProductImage::lastPhotoOfActiveProduct();
            }

            $image->delete();
        });

        // File dihapus setelah commit: bila transaksi gagal, baris dan file tetap utuh.
        $this->storage->disk((string) $this->config->get('catalog.images.disk'))->delete(array_values(array_filter([$image->path, $image->thumb_path])));
    }

    private function lockProduct(int $productId): Product
    {
        return Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
    }
}
