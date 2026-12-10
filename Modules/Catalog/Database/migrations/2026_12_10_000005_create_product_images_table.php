<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Diperlukan untuk FK komposit: foto varian harus milik produk yang sama.
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unique(['id', 'product_id']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products');
            // Opsional: foto untuk warna tertentu (FSD bagian 2).
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('path', 255)->unique();
            $table->string('alt', 160);
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->index(['product_id', 'sort_order']);
            $table->index('variant_id');
            $table->foreign(['variant_id', 'product_id'], 'product_images_variant_belongs_to_product')
                ->references(['id', 'product_id'])
                ->on('product_variants')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropUnique(['id', 'product_id']);
        });
    }
};
