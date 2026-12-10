<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Harga reseller bertingkat (ERD, FSD §12). Aturan "harga reseller ≤ retail" lintas tabel,
        // jadi dicek di aplikasi; PriceResolver juga tidak pernah memberi harga di atas retail.
        Schema::create('variant_group_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('customer_group_id')->constrained('customer_groups');
            $table->integer('min_qty')->default(1);
            $table->bigInteger('price');
            $table->timestampsTz();

            $table->unique(['variant_id', 'customer_group_id', 'min_qty'], 'variant_group_prices_tier_unique');
        });

        DB::statement('ALTER TABLE variant_group_prices ADD CONSTRAINT variant_group_prices_min_qty_check CHECK (min_qty >= 1)');
        DB::statement('ALTER TABLE variant_group_prices ADD CONSTRAINT variant_group_prices_price_check CHECK (price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('variant_group_prices');
    }
};
