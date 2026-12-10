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
        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');

        // Grup harga pelanggan (FR-21). Kode dipakai PriceResolver, jadi barisnya bagian dari skema.
        Schema::create('customer_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 64);
            $table->boolean('requires_approval')->default(false);
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();
        });
        DB::statement('CREATE UNIQUE INDEX customer_groups_single_default ON customer_groups ((true)) WHERE is_default');

        DB::table('customer_groups')->insert([
            ['code' => 'retail', 'name' => 'Retail', 'requires_approval' => false, 'is_default' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'reseller', 'name' => 'Reseller', 'requires_approval' => true, 'is_default' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            // Id publik; id angka tidak pernah keluar ke URL atau API.
            $table->char('ulid', 26)->unique();
            $table->foreignId('customer_group_id')->constrained('customer_groups');
            $table->string('name', 120);
            $table->string('email');
            $table->string('phone', 20)->nullable();
            $table->string('password');
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('google_id', 64)->nullable()->unique();
            $table->rememberToken();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique('email');
            $table->index('customer_group_id');
        });

        // Email case-insensitive (ERD: citext).
        DB::statement('ALTER TABLE customers ALTER COLUMN email TYPE citext');
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
        Schema::dropIfExists('customer_groups');
    }
};
