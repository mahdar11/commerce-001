<?php

declare(strict_types=1);

namespace Modules\Catalog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Catalog\Infrastructure\Models\Tag;

/**
 * @extends Factory<Tag>
 */
final class TagFactory extends Factory
{
    protected $model = Tag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Tag '.fake()->unique()->numberBetween(1, 99_999),
            // Mengikuti nama yang diisi test, kecuali slug juga diisi.
            'slug' => fn (array $attributes): string => Str::slug((string) $attributes['name']),
            'show_badge' => false,
            'home_position' => null,
        ];
    }
}
