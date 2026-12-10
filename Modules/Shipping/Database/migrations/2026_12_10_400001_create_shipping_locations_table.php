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
        // Sama seperti citext di migration Identity/Customer: database test paralel dibuat kosong.
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        // Kecamatan + kode tujuan JNE, diimpor dari data JNE (FSD §6). Kode tujuan checkout selalu dari sini.
        Schema::create('shipping_locations', function (Blueprint $table) {
            $table->id();
            $table->string('province', 64);
            $table->string('city', 64);
            $table->string('district', 64);
            $table->char('postal_code', 5)->nullable();
            $table->string('jne_origin_code', 16)->nullable();
            $table->string('jne_destination_code', 16);
            $table->timestampsTz();

            $table->unique(['province', 'city', 'district'], 'shipping_locations_district_unique');
        });

        // Pencarian "kecamatan kota provinsi" dengan ILIKE memakai indeks trigram (ERD).
        DB::statement("CREATE INDEX shipping_locations_search_trgm ON shipping_locations USING gin ((district || ' ' || city || ' ' || province) gin_trgm_ops)");
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_locations');
    }
};
