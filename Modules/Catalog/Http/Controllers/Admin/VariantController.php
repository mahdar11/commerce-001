<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Modules\Audit\Domain\Contracts\AuditTrail;
use Modules\Catalog\Http\Requests\Admin\GenerateVariantsRequest;
use Modules\Catalog\Http\Requests\Admin\UpdateVariantRequest;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Services\VariantGenerator;
use Modules\Catalog\Infrastructure\Services\VariantRemover;

final class VariantController
{
    public function store(GenerateVariantsRequest $request, Product $product, VariantGenerator $generator): RedirectResponse
    {
        $created = $generator->generate($product->id, $request->attributeValueIds(), $request->price(), $request->weightG());

        return to_route('admin.catalog.products.edit', $product)->with('flash.success', $created === []
            ? 'Tidak ada kombinasi baru; semua varian sudah ada.'
            : count($created).' varian baru dibuat.');
    }

    public function update(UpdateVariantRequest $request, ProductVariant $variant, AuditTrail $audit): RedirectResponse
    {
        $before = ['price' => $variant->price, 'compare_at_price' => $variant->compare_at_price];
        $variant->update([
            'price' => (int) $request->input('price'),
            'compare_at_price' => $request->compareAtPrice(),
            'weight_g' => (int) $request->input('weight_g'),
            'status' => (string) $request->input('status'),
        ]);
        $audit->change('variant', $variant->id, $variant->sku, [
            'price' => [$before['price'], $variant->price],
            'compare_at_price' => [$before['compare_at_price'], $variant->compare_at_price],
        ]);

        return to_route('admin.catalog.products.edit', $variant->product_id)
            ->with('flash.success', "Varian {$variant->sku} disimpan.");
    }

    /** Hanya untuk produk draf yang variannya salah dibuat; aturannya di VariantRemover. */
    public function destroy(ProductVariant $variant, VariantRemover $remover): RedirectResponse
    {
        $remover->remove($variant->id);

        return to_route('admin.catalog.products.edit', $variant->product_id)
            ->with('flash.success', "Varian {$variant->sku} dihapus.");
    }
}
