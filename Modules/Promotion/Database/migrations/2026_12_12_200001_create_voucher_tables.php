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
        // FR-14, ERD: vouchers.
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40);
            $table->string('type', 10);
            $table->bigInteger('value');
            $table->bigInteger('max_discount')->nullable();
            $table->bigInteger('min_subtotal')->default(0);
            $table->integer('quota')->nullable();
            $table->integer('per_customer_limit')->nullable();
            $table->integer('used_count')->default(0);
            $table->boolean('for_resellers')->default(false);
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
        });
        DB::statement('ALTER TABLE vouchers ALTER COLUMN code TYPE citext');
        // Kode voucher yang sudah dihapus boleh dipakai lagi, mis. LEBARAN tahun depan.
        DB::statement('CREATE UNIQUE INDEX vouchers_code_unique ON vouchers (code) WHERE deleted_at IS NULL');
        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_value_check CHECK ((type = 'fixed' AND value > 0) OR (type = 'percent' AND value BETWEEN 1 AND 100))");
        DB::statement('ALTER TABLE vouchers ADD CONSTRAINT vouchers_limits_check CHECK (max_discount > 0 AND min_subtotal >= 0 AND quota > 0 AND per_customer_limit > 0)');
        DB::statement('ALTER TABLE vouchers ADD CONSTRAINT vouchers_quota_check CHECK (used_count >= 0 AND (quota IS NULL OR used_count <= quota))');
        DB::statement('ALTER TABLE vouchers ADD CONSTRAINT vouchers_schedule_check CHECK (ends_at > starts_at)');

        // Tanpa baris = berlaku untuk semua kategori. Karena itu kategori tidak boleh hilang diam-diam (restrict).
        Schema::create('voucher_categories', function (Blueprint $table) {
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->primary(['voucher_id', 'category_id']);
            $table->index('category_id');
        });

        Schema::create('voucher_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->bigInteger('discount_amount');
            $table->string('status', 10)->default('used');
            $table->timestampsTz();

            $table->index(['voucher_id', 'customer_id', 'status']);
        });
        DB::statement("ALTER TABLE voucher_redemptions ADD CONSTRAINT voucher_redemptions_status_check CHECK (status IN ('used','released'))");
        DB::statement('ALTER TABLE voucher_redemptions ADD CONSTRAINT voucher_redemptions_amount_check CHECK (discount_amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_redemptions');
        Schema::dropIfExists('voucher_categories');
        Schema::dropIfExists('vouchers');
    }
};
