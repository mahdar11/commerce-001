<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Queries;

use Illuminate\Support\Carbon;
use Modules\Cms\Infrastructure\Models\Banner;
use Modules\Cms\Infrastructure\Services\BannerImages;

/** Read model banner untuk panel admin. */
final class BannerQuery
{
    public function __construct(private readonly BannerImages $images) {}

    /** @return list<array{id: int, title: string, image_url: string, link_url: string|null, starts_at: string|null, ends_at: string|null, sort_order: int, status: string, status_label: string}> */
    public function all(): array
    {
        return array_values(Banner::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn (Banner $banner) => [
            'id' => $banner->id,
            'title' => $banner->title,
            'image_url' => $this->images->url($banner->image_path),
            'link_url' => $banner->link_url,
            'starts_at' => $banner->starts_at?->toIso8601String(),
            'ends_at' => $banner->ends_at?->toIso8601String(),
            'sort_order' => $banner->sort_order,
            'status' => $banner->status()->value,
            'status_label' => $banner->status()->label(),
        ])->all());
    }

    /** @return array{id: int, title: string, image_url: string, link_url: string|null, starts_at: string|null, ends_at: string|null, sort_order: int, is_active: bool} */
    public function forEdit(Banner $banner): array
    {
        return [
            'id' => $banner->id,
            'title' => $banner->title,
            'image_url' => $this->images->url($banner->image_path),
            'link_url' => $banner->link_url,
            'starts_at' => $this->local($banner->starts_at),
            'ends_at' => $this->local($banner->ends_at),
            'sort_order' => $banner->sort_order,
            'is_active' => $banner->is_active,
        ];
    }

    /** Nilai untuk input datetime-local, dalam WIB. */
    private function local(?Carbon $time): ?string
    {
        return $time?->copy()->setTimezone(Banner::TIMEZONE)->format(Banner::SCHEDULE_FORMAT);
    }
}
