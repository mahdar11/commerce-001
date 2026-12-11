<?php

declare(strict_types=1);

namespace Modules\Report\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Report\Domain\ValueObjects\ReportPeriod;

/** Periode laporan; tanpa isian berarti 30 hari terakhir. */
final class SalesReportRequest extends FormRequest
{
    private const DEFAULT_DAYS = 30;

    private const MAX_DAYS = 366;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('from')) {
                return;
            }

            if (CarbonImmutable::parse((string) $this->input('from'))->diffInDays((string) $this->input('to')) >= self::MAX_DAYS) {
                $validator->errors()->add('to', 'Periode paling panjang satu tahun.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.required_with' => 'Isi tanggal awal.',
            'from.date_format' => 'Tanggal awal tidak valid.',
            'to.required_with' => 'Isi tanggal akhir.',
            'to.date_format' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }

    public function period(): ReportPeriod
    {
        return $this->filled('from')
            ? ReportPeriod::between((string) $this->input('from'), (string) $this->input('to'))
            : ReportPeriod::lastDays(self::DEFAULT_DAYS);
    }
}
