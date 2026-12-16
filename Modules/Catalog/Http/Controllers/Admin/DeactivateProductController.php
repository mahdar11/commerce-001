<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Services\ProductDeactivator;

/**
 * InvalidStatusTransition dipetakan ke error form `activation` di CatalogServiceProvider.
 */
final class DeactivateProductController
{
    public function __invoke(Product $product, ProductDeactivator $deactivator): RedirectResponse
    {
        $deactivator->deactivate($product->id);

        return to_route('admin.catalog.products.edit', $product)
            ->with('flash.success', 'Produk dinonaktifkan dan tidak tampil lagi di toko.');
    }
}
