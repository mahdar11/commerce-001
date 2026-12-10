<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Database\Factories\SizeChartFactory;
use Modules\Catalog\Domain\ValueObjects\SizeChartTable;

/**
 * @property int $id
 * @property string $name
 * @property string $unit
 * @property list<string> $columns
 * @property list<list<string>> $rows
 */
final class SizeChart extends Model
{
    /** @use HasFactory<SizeChartFactory> */
    use HasFactory;

    protected $table = 'size_charts';

    /** @var list<string> */
    protected $fillable = ['name', 'unit', 'columns', 'rows'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['columns' => 'array', 'rows' => 'array'];
    }

    /** Isi tabel selalu lewat VO agar bentuknya tervalidasi. */
    public static function fromTable(string $name, SizeChartTable $table): self
    {
        return self::create([
            'name' => $name,
            'unit' => 'cm',
            'columns' => $table->columns,
            'rows' => $table->rows,
        ]);
    }

    public function table(): SizeChartTable
    {
        return SizeChartTable::from($this->columns, $this->rows);
    }

    protected static function newFactory(): SizeChartFactory
    {
        return SizeChartFactory::new();
    }
}
