<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Cms\Domain\Exceptions\PageRequired;
use Modules\Cms\Http\Requests\PageRequest;
use Modules\Cms\Infrastructure\Models\Page;
use Modules\Cms\Infrastructure\Queries\PageQuery;
use Modules\Cms\Infrastructure\Services\PageEditor;

/** Halaman statis (FR-16): kebijakan privasi, S&K, FAQ, kebijakan retur, dan sejenisnya. */
final class PageController
{
    public function __construct(
        private readonly PageQuery $query,
        private readonly PageEditor $editor,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Cms/Admin/Pages/Index', ['pages' => $this->query->all()]);
    }

    public function create(): Response
    {
        return Inertia::render('Cms/Admin/Pages/Create');
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $page = $this->editor->create($request->pageData());

        return $this->backToList("Halaman {$page->title} disimpan.");
    }

    public function edit(Page $page): Response
    {
        return Inertia::render('Cms/Admin/Pages/Edit', ['page' => $this->query->forEdit($page)]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $this->editor->update($page, $request->pageData());

        return $this->backToList("Halaman {$page->title} disimpan.");
    }

    public function destroy(Page $page): RedirectResponse
    {
        try {
            $this->editor->delete($page);
        } catch (PageRequired $e) {
            throw ValidationException::withMessages(['page' => $e->getMessage()]);
        }

        return $this->backToList("Halaman {$page->title} dihapus.");
    }

    private function backToList(string $message): RedirectResponse
    {
        return to_route('admin.cms.pages.index')->with('flash.success', $message);
    }
}
