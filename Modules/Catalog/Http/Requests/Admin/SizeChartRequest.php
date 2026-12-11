<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;
use Modules\Catalog\Domain\ValueObjects\SizeChartTable;
use Modules\Catalog\Infrastructure\Models\SizeChart;

/**
 * Validasi form size chart admin. Batas ukuran dicek per sel di sini; bentuk tabel (jumlah sel per
 * baris, kolom/ukuran ganda) dicek SizeChartTable dan dilaporkan sebagai error "table".
 * Akses dijaga middleware admin.permission:catalog.manage di route.
 */
final class SizeChartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:120', $this->uniqueName()],
            'columns' => ['required', 'array', 'min:2', 'max:10'],
            'columns.*' => ['required', 'string', 'max:40'],
            'rows' => ['required', 'array', 'min:1', 'max:30'],
            'rows.*' => ['required', 'array', 'max:10'],
            'rows.*.*' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $tableErrors = array_filter(
                array_keys($validator->errors()->messages()),
                fn (string $key) => str_starts_with($key, 'columns') || str_starts_with($key, 'rows'),
            );

            if ($tableErrors !== []) {
                return;
            }

            try {
                $this->table();
            } catch (InvalidArgumentException $e) {
                $validator->errors()->add('table', $e->getMessage());
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'columns.min' => 'Size chart butuh kolom ukuran dan minimal satu kolom ukuran badan.',
            'columns.*.required' => 'Nama kolom wajib diisi.',
            'columns.*.max' => 'Nama kolom maksimal :max karakter.',
            'rows.required' => 'Size chart butuh minimal satu baris.',
            'rows.max' => 'Size chart maksimal :max baris.',
            'rows.*.*.required' => 'Sel tabel wajib diisi.',
            'rows.*.*.max' => 'Isi sel maksimal :max karakter.',
        ];
    }

    public function name(): string
    {
        return trim((string) $this->input('name'));
    }

    public function table(): SizeChartTable
    {
        return SizeChartTable::from((array) $this->input('columns'), (array) $this->input('rows'));
    }

    /** Nama unik tanpa membedakan huruf besar/kecil, supaya pilihan di form produk tidak membingungkan. */
    private function uniqueName(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $taken = SizeChart::query()
                ->whereRaw('lower(name) = lower(?)', [trim((string) $value)])
                ->when($this->sizeChart(), fn ($q, SizeChart $chart) => $q->whereKeyNot($chart->id))
                ->exists();

            if ($taken) {
                $fail('Nama size chart sudah dipakai.');
            }
        };
    }

    private function sizeChart(): ?SizeChart
    {
        $chart = $this->route('sizeChart');

        return $chart instanceof SizeChart ? $chart : null;
    }
}
