<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Catalog\Http\Requests\Admin\UpdateProductImageRequest;
use Modules\Catalog\Http\Requests\Admin\UploadProductImageRequest;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Services\ProductImageManager;
use Modules\Catalog\Infrastructure\Services\ProductImageUploader;

/**
 * Foto produk di panel admin (FR-04, FSD §2). Penolakan domain (InvalidProductImage)
 * dipetakan ke error form "image" oleh CatalogServiceProvider.
 */
final class ProductImageController
{
    public function store(UploadProductImageRequest $request, Product $product, ProductImageUploader $uploader): RedirectResponse
    {
        $uploader->upload($product->id, $request->image(), $request->variantId(), $request->string('alt')->toString());

        return $this->backToProduct($product->id, 'Foto diunggah.');
    }

    public function update(UpdateProductImageRequest $request, ProductImage $image): RedirectResponse
    {
        $image->update([
            'alt' => $request->string('alt')->trim()->toString(),
            'variant_id' => $request->variantId(),
        ]);

        return $this->backToProduct($image->product_id, 'Foto disimpan.');
    }

    public function reorder(Request $request, Product $product, ProductImageManager $images): RedirectResponse
    {
        $request->validate(['ids' => ['required', 'array', 'max:100'], 'ids.*' => ['integer']]);

        /** @var array<int|string> $ids */
        $ids = $request->input('ids');
        $images->reorder($product->id, array_values(array_map(intval(...), $ids)));

        return $this->backToProduct($product->id, 'Urutan foto disimpan.');
    }

    public function destroy(ProductImage $image, ProductImageManager $images): RedirectResponse
    {
        $images->delete($image);

        return $this->backToProduct($image->product_id, 'Foto dihapus.');
    }

    private function backToProduct(int $productId, string $message): RedirectResponse
    {
        return to_route('admin.catalog.products.edit', $productId)->with('flash.success', $message);
    }
}
