<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            // Urutan rak tag di beranda; null = tidak tampil di beranda.
            $table->unsignedSmallInteger('home_position')->nullable()->after('show_badge');
            $table->index('home_position');
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->dropIndex(['home_position']);
            $table->dropColumn('home_position');
        });
    }
};
