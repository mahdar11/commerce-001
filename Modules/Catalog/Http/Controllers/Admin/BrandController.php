<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Domain\Exceptions\InvalidProductImage;
use Modules\Catalog\Http\Requests\Admin\BrandRequest;
use Modules\Catalog\Infrastructure\Models\Brand;
use Modules\Catalog\Infrastructure\Queries\AdminBrandQuery;
use Modules\Catalog\Infrastructure\Services\BrandEditor;

/**
 * Brand di panel admin (FR-04). BrandInUse dipetakan ke error form "brand" oleh CatalogServiceProvider;
 * logo yang ditolak dilaporkan di field "logo" (bukan "image" seperti foto produk).
 */
final class BrandController
{
    public function __construct(
        private readonly AdminBrandQuery $query,
        private readonly BrandEditor $editor,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Catalog/Admin/Brands/Index', ['brands' => $this->query->all()]);
    }

    public function create(): Response
    {
        return Inertia::render('Catalog/Admin/Brands/Create');
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        try {
            $brand = $this->editor->create($request->name(), $request->slug(), $request->logo());
        } catch (InvalidProductImage $e) {
            throw ValidationException::withMessages(['logo' => $e->getMessage()]);
        }

        return $this->backToList("Brand {$brand->name} disimpan.");
    }

    public function edit(Brand $brand): Response
    {
        return Inertia::render('Catalog/Admin/Brands/Edit', ['brand' => $this->query->forEdit($brand)]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        try {
            $this->editor->update($brand, $request->name(), $request->slug(), $request->logo(), $request->removeLogo());
        } catch (InvalidProductImage $e) {
            throw ValidationException::withMessages(['logo' => $e->getMessage()]);
        }

        return $this->backToList("Brand {$brand->name} disimpan.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->editor->delete($brand);

        return $this->backToList("Brand {$brand->name} dihapus.");
    }

    private function backToList(string $message): RedirectResponse
    {
        return to_route('admin.catalog.brands.index')->with('flash.success', $message);
    }
}
