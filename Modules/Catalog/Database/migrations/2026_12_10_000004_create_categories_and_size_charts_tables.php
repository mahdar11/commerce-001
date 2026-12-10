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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories');
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('gender', 8)->default('unisex');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            // false untuk kategori tanpa ukuran badan (Tas); diwariskan ke subkategori. Belum ada di ERD.
            $table->boolean('requires_size_chart')->default(true);
            $table->timestampsTz();

            $table->index('parent_id');
        });
        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_gender_check CHECK (gender IN ('women','men','kids','unisex'))");
        DB::statement('ALTER TABLE categories ADD CONSTRAINT categories_not_own_parent CHECK (parent_id IS NULL OR parent_id <> id)');

        Schema::create('size_charts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('unit', 8)->default('cm');
            $table->jsonb('columns');
            $table->jsonb('rows');
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE size_charts ADD CONSTRAINT size_charts_unit_check CHECK (unit IN ('cm'))");
        DB::statement("ALTER TABLE size_charts ADD CONSTRAINT size_charts_table_shape CHECK (jsonb_typeof(columns) = 'array' AND jsonb_typeof(rows) = 'array')");

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained('categories');
            $table->foreignId('size_chart_id')->nullable()->constrained('size_charts');
            $table->timestampTz('published_at')->nullable();

            $table->index('category_id');
            $table->index('size_chart_id');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['size_chart_id']);
            $table->dropIndex(['category_id']);
            $table->dropIndex(['size_chart_id']);
            $table->dropColumn(['category_id', 'size_chart_id', 'published_at']);
        });

        Schema::dropIfExists('size_charts');
        Schema::dropIfExists('categories');
    }
};
