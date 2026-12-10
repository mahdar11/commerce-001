<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Http\Requests\Admin\GroupPriceRequest;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Queries\AdminGroupPriceQuery;
use Modules\Catalog\Infrastructure\Services\GroupPriceEditor;
use Modules\Customer\Domain\Contracts\PriceGroups;

/**
 * Harga reseller per varian dan tier jumlah (FR-21, FSD §12).
 */
final class GroupPriceController
{
    public function __construct(private readonly PriceGroups $groups) {}

    public function edit(Product $product, AdminGroupPriceQuery $query): Response
    {
        $group = $this->groups->reseller();

        return Inertia::render('Catalog/Admin/Products/GroupPrices', [
            'product' => ['id' => $product->id, 'name' => $product->name],
            'group' => ['name' => $group->name],
            'max_tiers' => GroupPriceRequest::MAX_TIERS,
            'variants' => $query->variantsFor($product, $group->id),
        ]);
    }

    public function update(GroupPriceRequest $request, Product $product, GroupPriceEditor $editor): RedirectResponse
    {
        $variantIds = $request->variantIds();
        $tiers = $request->tiers();
        $editor->replace($product, $this->groups->reseller()->id, $variantIds, $tiers);

        $count = count($variantIds);

        return to_route('admin.catalog.products.group-prices.edit', $product)->with('flash.success', $tiers === []
            ? "Harga reseller untuk {$count} varian dihapus; varian itu kembali ke harga retail."
            : "Harga reseller untuk {$count} varian disimpan.");
    }
}
