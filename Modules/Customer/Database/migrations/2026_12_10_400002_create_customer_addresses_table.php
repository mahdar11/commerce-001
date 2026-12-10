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
        // Buku alamat (ERD). Order menyimpan snapshot alamat, jadi alamat boleh dihapus permanen.
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('label', 30);
            $table->string('recipient_name', 120);
            $table->string('phone', 20);
            $table->string('address_line', 255);
            $table->foreignId('shipping_location_id')->constrained('shipping_locations');
            $table->char('postal_code', 5);
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();

            $table->index('customer_id');
        });

        DB::statement('CREATE UNIQUE INDEX customer_addresses_one_default ON customer_addresses (customer_id) WHERE is_default');
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
