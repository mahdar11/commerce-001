<?php

declare(strict_types=1);

namespace Modules\Catalog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Catalog\Infrastructure\Models\SizeChart;

/**
 * @extends Factory<SizeChart>
 */
final class SizeChartFactory extends Factory
{
    protected $model = SizeChart::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Size chart '.fake()->unique()->numberBetween(1, 99_999),
            'unit' => 'cm',
            'columns' => ['Ukuran', 'Lingkar dada', 'Panjang'],
            'rows' => [['S', '96', '68'], ['M', '100', '70'], ['L', '104', '72']],
        ];
    }
}
