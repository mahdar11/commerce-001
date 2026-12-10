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
        // Kode produk = awalan SKU (FSD: <KODE-PRODUK>-<WARNA>-<UKURAN>). Belum ada di ERD.
        Schema::table('products', function (Blueprint $table) {
            $table->string('code', 32)->nullable()->unique();
        });
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_code_format CHECK (code ~ '^[A-Z0-9]+(-[A-Z0-9]+)*$')");

        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 64);
            $table->string('type', 16)->default('select');
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE attributes ADD CONSTRAINT attributes_type_check CHECK (type IN ('select','swatch'))");

        // value = kode yang masuk ke SKU (mis. HTM, L); label = teks tampilan (mis. Hitam).
        Schema::create('attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('attributes');
            $table->string('value', 16);
            $table->string('label', 64);
            $table->char('hex_color', 7)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->unique(['attribute_id', 'value']);
            $table->unique(['id', 'attribute_id']);
        });
        DB::statement("ALTER TABLE attribute_values ADD CONSTRAINT attribute_values_value_format CHECK (value ~ '^[A-Z0-9]+$')");
        DB::statement("ALTER TABLE attribute_values ADD CONSTRAINT attribute_values_hex_format CHECK (hex_color IS NULL OR hex_color ~ '^#[0-9A-Fa-f]{6}$')");

        // attribute_id disalin dari attribute_values agar DB bisa menjamin satu nilai per atribut per varian.
        Schema::create('variant_attribute_values', function (Blueprint $table) {
            $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->unsignedBigInteger('attribute_value_id');
            $table->unsignedBigInteger('attribute_id');

            $table->primary(['variant_id', 'attribute_value_id']);
            $table->unique(['variant_id', 'attribute_id']);
            $table->index('attribute_value_id');
            $table->foreign(['attribute_value_id', 'attribute_id'])
                ->references(['id', 'attribute_id'])
                ->on('attribute_values');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('variant_attribute_values');
        Schema::dropIfExists('attribute_values');
        Schema::dropIfExists('attributes');

        DB::statement('ALTER TABLE products DROP CONSTRAINT IF EXISTS products_code_format');
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
