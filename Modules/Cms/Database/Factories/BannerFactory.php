<?php

declare(strict_types=1);

namespace Modules\Cms\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Cms\Infrastructure\Models\Banner;

/**
 * @extends Factory<Banner>
 */
final class BannerFactory extends Factory
{
    protected $model = Banner::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Banner '.fake()->unique()->numberBetween(1, 99_999),
            'image_path' => 'banners/'.strtolower((string) Str::ulid()).'.webp',
            'link_url' => null,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
