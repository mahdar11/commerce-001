<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Versi kecil untuk kartu, kategori, dan keranjang. Null: belum dibuat, dipakai foto penuh.
        Schema::table('product_images', function (Blueprint $table) {
            $table->string('thumb_path', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn('thumb_path');
        });
    }
};
