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
        // Harga coret (ERD): bila diisi harus lebih tinggi dari harga jual (FSD §2).
        Schema::table('product_variants', function (Blueprint $table) {
            $table->bigInteger('compare_at_price')->nullable()->after('price');
        });
        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT product_variants_compare_at_check '
            .'CHECK (compare_at_price IS NULL OR compare_at_price > price)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE product_variants DROP CONSTRAINT IF EXISTS product_variants_compare_at_check');
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('compare_at_price');
        });
    }
};
