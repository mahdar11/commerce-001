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
        // Satu order bisa punya > 1 percobaan bayar (ERD), tapi hanya satu yang pending.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->string('provider', 16)->default('xendit');
            $table->string('method', 32)->nullable();
            $table->string('external_id', 64);
            $table->string('invoice_url', 255);
            $table->bigInteger('amount');
            $table->string('status', 16)->default('pending');
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('expires_at');
            $table->jsonb('raw_response')->nullable();
            $table->timestampsTz();

            $table->unique(['provider', 'external_id']);
            $table->index('order_id');
        });

        DB::statement("CREATE UNIQUE INDEX payments_one_pending_per_order ON payments (order_id) WHERE status = 'pending'");
        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_check CHECK (amount > 0)');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending','paid','expired','failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
