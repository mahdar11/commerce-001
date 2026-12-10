<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\CustomerGroup;

/** Tier harga grup reseller untuk varian: [min_qty => harga]. */
function resellerTiers(ProductVariant $variant, array $tiers): void
{
    $groupId = CustomerGroup::where('code', 'reseller')->value('id');

    foreach ($tiers as $minQty => $price) {
        DB::table('variant_group_prices')->insert([
            'variant_id' => $variant->id, 'customer_group_id' => $groupId, 'min_qty' => $minQty, 'price' => $price,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
