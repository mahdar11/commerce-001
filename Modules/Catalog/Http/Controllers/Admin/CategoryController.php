<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Http\Requests\Admin\CategoryRequest;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Queries\AdminCategoryQuery;
use Modules\Catalog\Infrastructure\Services\CategoryEditor;

/**
 * Kategori di panel admin (FSD §8). Penolakan domain (InvalidCategoryChange) dipetakan
 * ke error form oleh CatalogServiceProvider.
 */
final class CategoryController
{
    public function __construct(
        private readonly AdminCategoryQuery $query,
        private readonly CategoryEditor $editor,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Catalog/Admin/Categories/Index', [
            'categories' => $this->query->tree(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Catalog/Admin/Categories/Create', [
            'parents' => $this->query->parentOptions(),
            'genders' => CategoryRequest::GENDERS,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = $this->editor->create($request->toData());

        return to_route('admin.catalog.categories.index')->with('flash.success', "Kategori {$category->name} disimpan.");
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('Catalog/Admin/Categories/Edit', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parent_id' => $category->parent_id,
                'gender' => $category->gender,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
                'requires_size_chart' => $category->requires_size_chart,
            ],
            'parents' => $this->query->parentOptions($category),
            'genders' => CategoryRequest::GENDERS,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->editor->update($category, $request->toData());

        return to_route('admin.catalog.categories.index')->with('flash.success', "Kategori {$category->name} disimpan.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->editor->delete($category);

        return to_route('admin.catalog.categories.index')->with('flash.success', "Kategori {$category->name} dihapus.");
    }
}
