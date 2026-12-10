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
        // Snapshot penuh (ERD): perubahan harga atau alamat kemudian tidak mengubah order lama.
        // voucher_id menyusul bersama modul Promotion.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->string('order_number', 32)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('status', 32)->default('pending_payment');
            $table->bigInteger('subtotal');
            $table->bigInteger('discount_total')->default(0);
            $table->bigInteger('shipping_cost');
            $table->bigInteger('insurance_cost')->default(0);
            $table->bigInteger('grand_total');
            $table->integer('total_weight_g');
            $table->jsonb('shipping_address');
            $table->string('notes', 500)->nullable();
            $table->timestampTz('payment_expires_at');
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestampsTz();

            $table->index(['status', 'payment_expires_at'], 'orders_status_expiry_idx');
        });

        DB::statement('CREATE INDEX orders_customer_created_idx ON orders (customer_id, created_at DESC)');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('pending_payment','paid','processing','shipped','delivered','completed','delivery_failed','cancelled','expired'))");
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_amounts_check CHECK (subtotal >= 0 AND discount_total >= 0 AND shipping_cost >= 0 AND insurance_cost >= 0 AND grand_total >= 0 AND total_weight_g >= 0)');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_consistent CHECK (grand_total = subtotal - discount_total + shipping_cost + insurance_cost)');

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants');
            $table->string('product_name', 255);
            $table->string('variant_label', 120);
            $table->string('sku', 64);
            $table->bigInteger('unit_price');
            $table->string('price_group', 32)->default('retail');
            $table->integer('qty');
            $table->bigInteger('line_total');
            $table->integer('weight_g');

            $table->unique(['order_id', 'variant_id']);
        });

        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_qty_check CHECK (qty > 0)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_unit_price_check CHECK (unit_price >= 0)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_line_total_check CHECK (line_total = unit_price * qty)');

        // Append-only: tidak di-update atau dihapus dari aplikasi (ERD).
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('actor_type', 16);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('order_id');
        });

        DB::statement("ALTER TABLE order_status_histories ADD CONSTRAINT order_status_histories_actor_check CHECK (actor_type IN ('customer','admin','payment','shipping','system'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
