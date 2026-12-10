<?php

declare(strict_types=1);

use Modules\Catalog\Domain\ValueObjects\SizeChartTable;

it('accepts a chart whose rows match the columns (FR-06)', function () {
    $chart = SizeChartTable::from(
        ['Ukuran', 'Lingkar dada', 'Panjang'],
        [['S', '96', '68'], ['M', '100', '70']],
    );

    expect($chart->columns)->toBe(['Ukuran', 'Lingkar dada', 'Panjang'])
        ->and($chart->rows)->toBe([['S', '96', '68'], ['M', '100', '70']]);
});

it('trims cell and column text', function () {
    $chart = SizeChartTable::from([' Ukuran ', 'Panjang kaki '], [[' 38 ', ' 24 ']]);

    expect($chart->columns)->toBe(['Ukuran', 'Panjang kaki'])
        ->and($chart->rows)->toBe([['38', '24']]);
});

it('rejects invalid charts', function (array $columns, array $rows) {
    SizeChartTable::from($columns, $rows);
})->throws(InvalidArgumentException::class)->with([
    'needs a size column and one measurement' => [['Ukuran'], [['S']]],
    'empty column name' => [['Ukuran', ''], [['S', '96']]],
    'duplicate column name' => [['Ukuran', 'Panjang', 'panjang'], [['S', '1', '2']]],
    'no rows' => [['Ukuran', 'Panjang'], []],
    'row shorter than columns' => [['Ukuran', 'Panjang'], [['S']]],
    'row longer than columns' => [['Ukuran', 'Panjang'], [['S', '68', '70']]],
    'empty size label' => [['Ukuran', 'Panjang'], [['', '68']]],
    'duplicate size label' => [['Ukuran', 'Panjang'], [['S', '68'], ['S', '70']]],
    'non string cell' => [['Ukuran', 'Panjang'], [['S', 68]]],
]);
