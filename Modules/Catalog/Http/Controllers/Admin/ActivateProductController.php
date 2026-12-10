<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Services\ProductActivator;

/**
 * Exception ProductCannotBeActivated / InvalidStatusTransition dipetakan ke error form
 * di CatalogServiceProvider, bukan di sini.
 */
final class ActivateProductController
{
    public function __invoke(Product $product, ProductActivator $activator): RedirectResponse
    {
        $activator->activate($product->id);

        return to_route('admin.catalog.products.edit', $product)
            ->with('flash.success', 'Produk aktif dan tampil di toko.');
    }
}
