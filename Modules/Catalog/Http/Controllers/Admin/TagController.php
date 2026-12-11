<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Http\Requests\Admin\TagRequest;
use Modules\Catalog\Infrastructure\Models\Tag;
use Modules\Catalog\Infrastructure\Queries\AdminTagQuery;
use Modules\Catalog\Infrastructure\Services\TagEditor;

/** Tag produk di panel admin (FR-04). */
final class TagController
{
    public function __construct(
        private readonly AdminTagQuery $query,
        private readonly TagEditor $editor,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Catalog/Admin/Tags/Index', ['tags' => $this->query->all()]);
    }

    public function create(): Response
    {
        return Inertia::render('Catalog/Admin/Tags/Create');
    }

    public function store(TagRequest $request): RedirectResponse
    {
        $tag = $this->editor->create($request->tagData());

        return $this->backToList("Tag {$tag->name} disimpan.");
    }

    public function edit(Tag $tag): Response
    {
        return Inertia::render('Catalog/Admin/Tags/Edit', ['tag' => $this->query->forEdit($tag)]);
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        $this->editor->update($tag, $request->tagData());

        return $this->backToList("Tag {$tag->name} disimpan.");
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $products = $this->editor->delete($tag);

        return $this->backToList($products === 0 ? "Tag {$tag->name} dihapus." : "Tag {$tag->name} dihapus dari {$products} produk.");
    }

    private function backToList(string $message): RedirectResponse
    {
        return to_route('admin.catalog.tags.index')->with('flash.success', $message);
    }
}
