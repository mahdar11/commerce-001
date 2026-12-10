<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\ValueObjects;

use InvalidArgumentException;

/**
 * Tabel size chart (FR-06): kolom pertama label ukuran, kolom lain ukuran dalam cm,
 * mis. ['Ukuran', 'Lingkar dada', 'Panjang'] dengan baris ['S', '96', '68'].
 * Nilai disimpan sebagai teks agar rentang seperti "96-100" tetap bisa ditulis.
 */
final readonly class SizeChartTable
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<string>>  $rows
     */
    private function __construct(
        public array $columns,
        public array $rows,
    ) {}

    /**
     * @param  array<mixed>  $columns
     * @param  array<mixed>  $rows
     */
    public static function from(array $columns, array $rows): self
    {
        $columns = self::cells(array_values($columns), 'Nama kolom');

        if (count($columns) < 2) {
            throw new InvalidArgumentException('Size chart butuh kolom ukuran dan minimal satu kolom ukuran badan.');
        }

        self::assertUnique($columns, 'Nama kolom');

        if ($rows === []) {
            throw new InvalidArgumentException('Size chart butuh minimal satu baris.');
        }

        $cleanRows = [];

        foreach (array_values($rows) as $index => $row) {
            if (! is_array($row) || count($row) !== count($columns)) {
                throw new InvalidArgumentException('Baris '.($index + 1).' harus berisi '.count($columns).' sel.');
            }

            $cleanRows[] = self::cells(array_values($row), 'Sel baris '.($index + 1));
        }

        self::assertUnique(array_map(fn (array $row) => $row[0], $cleanRows), 'Label ukuran');

        return new self($columns, $cleanRows);
    }

    /**
     * @param  list<mixed>  $values
     * @return list<string>
     */
    private static function cells(array $values, string $what): array
    {
        $cells = [];

        foreach ($values as $value) {
            if (! is_string($value) || trim($value) === '') {
                throw new InvalidArgumentException("{$what} harus berupa teks yang tidak kosong.");
            }

            $cells[] = trim($value);
        }

        return $cells;
    }

    /**
     * @param  list<string>  $values
     */
    private static function assertUnique(array $values, string $what): void
    {
        $normalized = array_map(fn (string $v) => mb_strtolower($v), $values);

        if (count(array_unique($normalized)) !== count($normalized)) {
            throw new InvalidArgumentException("{$what} tidak boleh ganda.");
        }
    }
}
