<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Tier harga reseller yang sama untuk varian terpilih. Izin resellers.price dijaga di route;
 * aturan harga ≤ retail dicek ulang di GroupPriceEditor dengan varian terkunci.
 */
final class GroupPriceRequest extends FormRequest
{
    public const MAX_TIERS = 5;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'variant_ids' => ['required', 'array', 'min:1', 'max:200'],
            'variant_ids.*' => ['integer', 'distinct'],
            // Daftar kosong = hapus harga reseller varian terpilih.
            'tiers' => ['present', 'array', 'max:'.self::MAX_TIERS],
            'tiers.*' => ['array:min_qty,price'],
            'tiers.*.min_qty' => ['required', 'integer', 'min:1', 'max:10000', 'distinct'],
            'tiers.*.price' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'variant_ids.required' => 'Pilih minimal satu varian.',
            'variant_ids.min' => 'Pilih minimal satu varian.',
            'tiers.max' => 'Maksimal '.self::MAX_TIERS.' tier harga.',
            'tiers.*.min_qty.distinct' => 'Jumlah minimum tiap tier harus berbeda.',
            'tiers.*.min_qty.min' => 'Jumlah minimum paling sedikit 1.',
            'tiers.*.price.min' => 'Harga paling sedikit Rp1.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // Beli lebih banyak tidak boleh lebih mahal per pcs.
            $previous = null;
            foreach ($this->tiers() as $tier) {
                if ($previous !== null && $tier['price'] > $previous['price']) {
                    $validator->errors()->add('tiers', sprintf(
                        'Harga untuk ≥ %d pcs (%s) tidak boleh lebih mahal dari harga untuk ≥ %d pcs (%s).',
                        $tier['min_qty'], Money::of($tier['price'])->format(),
                        $previous['min_qty'], Money::of($previous['price'])->format(),
                    ));

                    return;
                }
                $previous = $tier;
            }
        }];
    }

    /**
     * @return list<int>
     */
    public function variantIds(): array
    {
        return array_values(array_map(intval(...), (array) $this->input('variant_ids')));
    }

    /**
     * Tier urut min_qty naik.
     *
     * @return list<array{min_qty: int, price: int}>
     */
    public function tiers(): array
    {
        $tiers = array_map(fn (mixed $tier) => [
            'min_qty' => (int) (is_array($tier) ? ($tier['min_qty'] ?? 0) : 0),
            'price' => (int) (is_array($tier) ? ($tier['price'] ?? 0) : 0),
        ], array_values((array) $this->input('tiers')));
        usort($tiers, fn (array $a, array $b) => $a['min_qty'] <=> $b['min_qty']);

        return $tiers;
    }
}
