<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Cms\Http\Requests\BannerRequest;
use Modules\Cms\Infrastructure\Models\Banner;
use Modules\Cms\Infrastructure\Queries\BannerQuery;
use Modules\Cms\Infrastructure\Services\BannerEditor;
use Modules\SharedKernel\Domain\Exceptions\UnsafeImage;

/** Banner beranda di panel admin (FR-16). */
final class BannerController
{
    public function __construct(
        private readonly BannerQuery $query,
        private readonly BannerEditor $editor,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Cms/Admin/Banners/Index', ['banners' => $this->query->all()]);
    }

    public function create(): Response
    {
        return Inertia::render('Cms/Admin/Banners/Create');
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $image = $request->image() ?? throw ValidationException::withMessages(['image' => 'Pilih gambar banner.']);

        try {
            $banner = $this->editor->create($request->bannerData(), $image);
        } catch (UnsafeImage $e) {
            throw ValidationException::withMessages(['image' => $e->getMessage()]);
        }

        return $this->backToList("Banner {$banner->title} disimpan.");
    }

    public function edit(Banner $banner): Response
    {
        return Inertia::render('Cms/Admin/Banners/Edit', ['banner' => $this->query->forEdit($banner)]);
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        try {
            $this->editor->update($banner, $request->bannerData(), $request->image());
        } catch (UnsafeImage $e) {
            throw ValidationException::withMessages(['image' => $e->getMessage()]);
        }

        return $this->backToList("Banner {$banner->title} disimpan.");
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->editor->delete($banner);

        return $this->backToList("Banner {$banner->title} dihapus.");
    }

    private function backToList(string $message): RedirectResponse
    {
        return to_route('admin.cms.banners.index')->with('flash.success', $message);
    }
}
