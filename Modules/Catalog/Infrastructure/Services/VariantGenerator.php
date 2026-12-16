<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Events\VariantsGenerated;
use Modules\Catalog\Domain\Exceptions\InvalidVariantSelection;
use Modules\Catalog\Domain\Services\VariantMatrix;
use Modules\Catalog\Domain\ValueObjects\Sku;
use Modules\Catalog\Domain\ValueObjects\VariantOption;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Generator varian (FR-05, FSD bagian 2): admin memilih nilai atribut, sistem membuat satu SKU
 * per kombinasi. Kombinasi yang sudah ada dilewati, sehingga aman dijalankan ulang setelah
 * menambah ukuran atau warna. Kombinasi yang pernah dihapus (VariantRemover) dipulihkan sebagai
 * varian baru. Harga dan berat awal sama untuk semua SKU baru; admin mengubah per baris.
 */
final class VariantGenerator
{
    public function __construct(private readonly Dispatcher $events) {}

    /**
     * @param  list<int>  $attributeValueIds
     * @return list<int> id varian yang baru dibuat atau dipulihkan, urut pembuatan
     */
    public function generate(int $productId, array $attributeValueIds, Money $price, int $weightG): array
    {
        if ($weightG <= 0) {
            throw InvalidVariantSelection::nonPositiveWeight($weightG);
        }

        $valueIds = array_values(array_unique($attributeValueIds));

        if ($valueIds === []) {
            throw InvalidVariantSelection::noAttributeValues();
        }

        return DB::transaction(function () use ($productId, $valueIds, $price, $weightG): array {
            // Kunci produk agar dua generator untuk produk yang sama tidak berjalan bersamaan.
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            if ($product->code === null) {
                throw InvalidVariantSelection::missingProductCode($productId);
            }

            $values = AttributeValue::query()
                ->with('attribute')
                ->whereIn('id', $valueIds)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->keyBy('id');

            $unknown = array_values(array_diff($valueIds, $values->keys()->all()));

            if ($unknown !== []) {
                throw InvalidVariantSelection::unknownAttributeValues($unknown);
            }

            $options = array_values($values
                ->map(fn (AttributeValue $value) => new VariantOption($value->attribute->code, $value->id, $value->value))
                ->all());

            $existing = ProductVariant::withTrashed()
                ->where('product_id', $product->id)
                ->get()
                ->keyBy('sku');

            $created = [];

            foreach (VariantMatrix::combinations($options) as $combination) {
                $sku = Sku::compose($product->code, array_map(fn (VariantOption $o) => $o->code, $combination));

                $found = $existing->get($sku->value);

                if ($found !== null) {
                    if ($found->trashed()) {
                        $found->restore();
                        // Diperlakukan seperti varian baru: harga coret lama bisa bertentangan dengan harga baru.
                        $found->update(['price' => $price->amount, 'compare_at_price' => null, 'weight_g' => $weightG, 'status' => 'active']);
                        $created[] = $found->id;
                    }

                    continue;
                }

                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => $sku->value,
                    'price' => $price->amount,
                    'weight_g' => $weightG,
                    'status' => 'active',
                ]);

                $variant->attributeValues()->attach(collect($combination)->mapWithKeys(fn (VariantOption $o) => [
                    $o->valueId => ['attribute_id' => $values->get($o->valueId)?->attribute_id],
                ])->all());

                $created[] = $variant->id;
            }

            if ($created !== []) {
                $this->events->dispatch(new VariantsGenerated($product->id, $created));
            }

            return $created;
        });
    }
}
