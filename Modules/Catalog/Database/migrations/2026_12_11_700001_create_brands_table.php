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
        // ERD: brand opsional per produk (FR-04).
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->string('logo_path', 255)->nullable();
            $table->timestampsTz();
        });
        DB::statement('CREATE UNIQUE INDEX brands_name_lower_unique ON brands (lower(name))');

        Schema::table('products', function (Blueprint $table) {
            // restrict: brand yang masih dipakai tidak bisa dihapus (dicek juga di BrandEditor).
            $table->foreignId('brand_id')->nullable()->after('category_id')->constrained('brands')->restrictOnDelete();
            $table->index('brand_id');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
        });
        Schema::dropIfExists('brands');
    }
};
