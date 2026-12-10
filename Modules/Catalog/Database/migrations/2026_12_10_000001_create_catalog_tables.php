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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('slug', 220)->unique();
            $table->string('status', 16)->default('draft');
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products');
            $table->string('sku', 64)->unique();
            $table->bigInteger('price');
            $table->integer('weight_g');
            $table->string('status', 16)->default('active');
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['product_id', 'status']);
        });

        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT product_variants_price_check CHECK (price >= 0)');
        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT product_variants_weight_check CHECK (weight_g > 0)');
        DB::statement("ALTER TABLE product_variants ADD CONSTRAINT product_variants_status_check CHECK (status IN ('active','inactive'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
    }
};
