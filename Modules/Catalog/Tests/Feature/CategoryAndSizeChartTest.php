<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\ValueObjects\SizeChartTable;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\SizeChart;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

it('requires a size chart unless the category or an ancestor opts out (bags)', function () {
    $women = Category::factory()->create(['slug' => 'pakaian-wanita']);
    $gamis = Category::factory()->create(['slug' => 'gamis', 'parent_id' => $women->id]);
    $bags = Category::factory()->create(['slug' => 'tas', 'requires_size_chart' => false]);
    $tote = Category::factory()->create(['slug' => 'tote', 'parent_id' => $bags->id]);

    expect($women->requiresSizeChart())->toBeTrue()
        ->and($gamis->requiresSizeChart())->toBeTrue()
        ->and($bags->requiresSizeChart())->toBeFalse()
        ->and($tote->requiresSizeChart())->toBeFalse();
});

it('stops walking up when the category tree has a cycle', function () {
    $a = Category::factory()->create();
    $b = Category::factory()->create(['parent_id' => $a->id]);
    DB::table('categories')->where('id', $a->id)->update(['parent_id' => $b->id]);

    expect($b->requiresSizeChart())->toBeTrue();
});

it('lets the database refuse a category that is its own parent', function () {
    $category = Category::factory()->create();

    expect(fn () => DB::table('categories')->where('id', $category->id)->update(['parent_id' => $category->id]))
        ->toThrow(QueryException::class, 'categories_not_own_parent');
});

it('stores and reads a size chart table', function () {
    $chart = SizeChart::fromTable('Gamis dewasa', SizeChartTable::from(
        ['Ukuran', 'Lingkar dada', 'Panjang'],
        [['S', '96', '135'], ['M', '100', '138']],
    ));

    $fresh = SizeChart::findOrFail($chart->id);

    expect($fresh->unit)->toBe('cm')
        ->and($fresh->table()->columns)->toBe(['Ukuran', 'Lingkar dada', 'Panjang'])
        ->and($fresh->table()->rows)->toBe([['S', '96', '135'], ['M', '100', '138']]);
});

it('lets the database refuse units other than cm and non array tables', function (array $override, string $constraint) {
    expect(fn () => DB::table('size_charts')->insert([...[
        'name' => 'X', 'unit' => 'cm', 'columns' => '["Ukuran","Panjang"]', 'rows' => '[["S","1"]]',
        'created_at' => now(), 'updated_at' => now(),
    ], ...$override]))->toThrow(QueryException::class, $constraint);
})->with([
    'inch' => [['unit' => 'inch'], 'size_charts_unit_check'],
    'columns not array' => [['columns' => '{"a":1}'], 'size_charts_table_shape'],
    'rows not array' => [['rows' => '"S"'], 'size_charts_table_shape'],
]);
