<?php

declare(strict_types=1);

namespace Modules\Promotion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Catalog\Domain\Contracts\CategoryDirectory;
use Modules\Promotion\Domain\Enums\VoucherType;
use Modules\Promotion\Infrastructure\Models\Voucher;

/** Form voucher admin (FR-14). Akses dijaga middleware admin.permission:vouchers.manage di route. */
final class VoucherRequest extends FormRequest
{
    /** Batas wajar; menahan salah ketik nol yang berlebih. */
    private const MAX_RUPIAH = 100_000_000;

    private const MAX_USES = 1_000_000;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        $this->merge(['code' => is_string($code) ? strtoupper(trim($code)) : '']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $voucher = $this->route('voucher');

        return [
            'code' => [
                'required', 'string', 'regex:/^[A-Z0-9][A-Z0-9_-]{2,39}$/D',
                // Kolom citext: pembandingan tidak membedakan huruf besar/kecil.
                Rule::unique('vouchers', 'code')->withoutTrashed()->ignore($voucher instanceof Voucher ? $voucher->id : null),
            ],
            'type' => ['required', Rule::enum(VoucherType::class)],
            'value' => ['required', 'integer', 'min:1', 'max:'.($this->isPercent() ? 100 : self::MAX_RUPIAH)],
            'max_discount' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_RUPIAH],
            'min_subtotal' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_RUPIAH],
            'quota' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_USES],
            'per_customer_limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_USES],
            'starts_at' => ['nullable', 'date_format:'.Voucher::SCHEDULE_FORMAT],
            'ends_at' => ['nullable', 'date_format:'.Voucher::SCHEDULE_FORMAT],
            'category_ids' => ['nullable', 'array', 'max:200'],
            'category_ids.*' => ['integer'],
            'for_resellers' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(CategoryDirectory $categories): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                    return;
                }

                $start = $this->schedule('starts_at');
                $end = $this->schedule('ends_at');
                if ($start !== null && $end !== null && $end->lessThanOrEqualTo($start)) {
                    $validator->errors()->add('ends_at', 'Waktu selesai harus setelah waktu mulai.');
                }
            },
            function (Validator $validator) use ($categories): void {
                if ($validator->errors()->has('category_ids') || $validator->errors()->has('category_ids.*')) {
                    return;
                }

                if (array_diff($this->categoryIds(), array_column($categories->options(), 'id')) !== []) {
                    $validator->errors()->add('category_ids', 'Ada kategori yang sudah tidak ada. Muat ulang halaman ini.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Isi kode voucher.',
            'code.regex' => 'Kode berisi 3–40 huruf, angka, - atau _, tanpa spasi.',
            'code.unique' => 'Kode ini sudah dipakai voucher lain.',
            'value.required' => 'Isi besar potongan.',
            'value.integer' => 'Isi angka bulat tanpa titik.',
            'value.min' => 'Besar potongan minimal 1.',
            'value.max' => $this->isPercent() ? 'Persen paling besar 100.' : 'Potongan terlalu besar.',
        ];
    }

    /** @return array{code: string, type: VoucherType, value: int, max_discount: int|null, min_subtotal: int, quota: int|null, per_customer_limit: int|null, for_resellers: bool, starts_at: Carbon|null, ends_at: Carbon|null, is_active: bool} */
    public function voucherData(): array
    {
        return [
            'code' => (string) $this->input('code'),
            'type' => VoucherType::from((string) $this->input('type')),
            'value' => $this->integer('value'),
            // Potongan nominal sudah pasti besarnya; batas hanya berarti untuk persen.
            'max_discount' => $this->isPercent() ? $this->optionalInt('max_discount') : null,
            'min_subtotal' => $this->optionalInt('min_subtotal') ?? 0,
            'quota' => $this->optionalInt('quota'),
            'per_customer_limit' => $this->optionalInt('per_customer_limit'),
            'for_resellers' => $this->boolean('for_resellers'),
            'starts_at' => $this->schedule('starts_at'),
            'ends_at' => $this->schedule('ends_at'),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /** @return list<int> */
    public function categoryIds(): array
    {
        return array_values(array_unique(array_map(fn (mixed $id): int => (int) $id, (array) $this->input('category_ids'))));
    }

    private function isPercent(): bool
    {
        return $this->input('type') === VoucherType::Percent->value;
    }

    private function optionalInt(string $field): ?int
    {
        return $this->filled($field) ? $this->integer($field) : null;
    }

    /** Waktu dari form (WIB) sebagai UTC. */
    private function schedule(string $field): ?Carbon
    {
        $value = $this->input($field);
        if (! is_string($value) || $value === '') {
            return null;
        }

        return Carbon::createFromFormat('!'.Voucher::SCHEDULE_FORMAT, $value, Voucher::TIMEZONE)?->utc();
    }
}
