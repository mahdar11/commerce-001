<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\Cms\Domain\Contracts\HomeBanner;
use Modules\Cms\Domain\Contracts\HomeBanners;
use Modules\Cms\Infrastructure\Models\Banner;

/** Tidak di-cache: jadwal tayang harus tepat waktu dan beranda hanya butuh satu query kecil. */
final class EloquentHomeBanners implements HomeBanners
{
    /** Banner ke-4 dan seterusnya jarang dilihat; tiga cukup untuk satu baris titik penanda. */
    private const LIMIT = 3;

    public function __construct(private readonly BannerImages $images) {}

    public function live(): array
    {
        $now = Carbon::now();

        return array_values(Banner::query()
            ->where('position', 'home')
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Banner $banner) => new HomeBanner($banner->title, $this->images->url($banner->image_path), $banner->link_url))
            ->all());
    }
}
