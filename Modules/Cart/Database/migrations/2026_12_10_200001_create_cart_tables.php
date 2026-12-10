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
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
            // SHA-256 dari token di cookie tamu; token aslinya tidak pernah disimpan.
            $table->char('token', 64)->nullable()->unique();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampsTz();

            $table->index('expires_at');
        });
        DB::statement('ALTER TABLE carts ADD CONSTRAINT carts_has_owner CHECK (customer_id IS NOT NULL OR token IS NOT NULL)');
        DB::statement('CREATE UNIQUE INDEX carts_one_per_customer ON carts (customer_id) WHERE customer_id IS NOT NULL');

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants');
            $table->integer('qty');
            // Harga saat dimasukkan, hanya untuk peringatan "harga berubah" (FSD §3). Belum ada di ERD.
            $table->bigInteger('added_unit_price');
            $table->timestampsTz();

            $table->unique(['cart_id', 'variant_id']);
            $table->index('variant_id');
        });
        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_qty_check CHECK (qty BETWEEN 1 AND 10)');
        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_price_check CHECK (added_unit_price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
