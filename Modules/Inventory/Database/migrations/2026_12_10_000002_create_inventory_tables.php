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
        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->foreignId('variant_id')->primary()->constrained('product_variants');
            $table->integer('on_hand')->default(0);
            $table->integer('reserved')->default(0);
            $table->integer('low_stock_threshold')->default(3);
            $table->integer('version')->default(0);
            $table->timestampTz('updated_at')->useCurrent();
        });

        DB::statement('ALTER TABLE inventory_stocks ADD CONSTRAINT stock_non_negative '
            .'CHECK (on_hand >= 0 AND reserved >= 0 AND reserved <= on_hand)');

        // order_id belum berelasi ke tabel orders (modul Order dibangun setelah Inventory).
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->foreignId('variant_id')->constrained('product_variants');
            $table->integer('qty');
            $table->string('status', 16)->default('active');
            $table->timestampTz('expires_at');
            $table->timestampsTz();

            $table->unique(['order_id', 'variant_id']);
        });

        DB::statement('ALTER TABLE stock_reservations ADD CONSTRAINT stock_reservations_qty_check CHECK (qty > 0)');
        DB::statement('ALTER TABLE stock_reservations ADD CONSTRAINT stock_reservations_status_check '
            ."CHECK (status IN ('active','committed','released'))");

        // Ledger append-only: tidak pernah di-update dari aplikasi (ERD).
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants');
            $table->string('type', 16);
            $table->integer('qty');
            $table->string('reference_type', 32)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_type_check '
            ."CHECK (type IN ('in','out','reserve','release','adjust'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('inventory_stocks');
    }
};
