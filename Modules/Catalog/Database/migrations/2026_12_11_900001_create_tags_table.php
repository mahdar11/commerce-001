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
        // FR-04: tag bebas buatan admin (mis. "Lebaran", "Best Seller"), banyak-ke-banyak dengan produk.
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->string('slug', 60)->unique();
            // Tampil sebagai label di kartu produk storefront.
            $table->boolean('show_badge')->default(false);
            $table->timestampsTz();
        });
        DB::statement('CREATE UNIQUE INDEX tags_name_lower_unique ON tags (lower(name))');

        Schema::create('product_tag', function (Blueprint $table) {
            // cascade: menghapus tag hanya melepasnya dari produk.
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->primary(['product_id', 'tag_id']);
            $table->index('tag_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_tag');
        Schema::dropIfExists('tags');
    }
};
