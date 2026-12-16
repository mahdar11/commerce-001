<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Domain\Enums\ActivationRequirement;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Http\Requests\Admin\ProductRequest;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Queries\AdminProductQuery;
use Modules\Catalog\Infrastructure\Services\ProductActivator;
use Modules\Catalog\Infrastructure\Services\ProductEditor;
use Modules\SharedKernel\Http\TextInput;

final class ProductController
{
    public function __construct(
        private readonly AdminProductQuery $query,
        private readonly ProductEditor $editor,
    ) {}

    public function index(Request $request): Response
    {
        $search = TextInput::trimmed($request->query('search'));

        return Inertia::render('Catalog/Admin/Products/Index', [
            'filters' => ['search' => $search],
            'products' => $this->query->paginate($search),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Catalog/Admin/Products/Create', [
            'options' => $this->query->formOptions(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->editor->create($request->toData());

        return to_route('admin.catalog.products.edit', $product)
            ->with('flash.success', 'Produk dibuat sebagai draf.');
    }

    public function edit(Product $product, ProductActivator $activator): Response
    {
        $status = ProductStatus::from($product->status);

        return Inertia::render('Catalog/Admin/Products/Edit', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'code' => $product->code,
                'slug' => $product->slug,
                'status' => $status->value,
                'status_label' => $status->label(),
                'category_id' => $product->category_id,
                'size_chart_id' => $product->size_chart_id,
                'brand_id' => $product->brand_id,
                'tag_ids' => $product->tags()->pluck('tags.id')->map(fn (mixed $id): int => (int) $id)->all(),
                'slug_locked' => $status !== ProductStatus::Draft,
                'code_locked' => ProductVariant::withTrashed()->where('product_id', $product->id)->exists(),
            ],
            'activation' => [
                'can_activate' => $status->canTransitionTo(ProductStatus::Active),
                'can_deactivate' => $status->canTransitionTo(ProductStatus::Archived),
                'missing' => array_map(fn (ActivationRequirement $r) => $r->label(), $activator->missingFor($product)),
            ],
            'variants' => $this->query->variantsFor($product),
            'images' => $this->query->imagesFor($product),
            'attributes' => $this->query->attributeOptions(),
            'options' => $this->query->formOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->editor->update($product, $request->toData());

        return to_route('admin.catalog.products.edit', $product)
            ->with('flash.success', 'Perubahan produk disimpan.');
    }
}
