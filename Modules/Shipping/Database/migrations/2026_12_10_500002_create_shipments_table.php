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
        // Satu order satu kiriman (MVP). Ongkir disimpan sebagai snapshot saat checkout (FSD §6).
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders');
            $table->string('courier', 16)->default('jne');
            $table->string('service_code', 16);
            $table->string('service_name', 64);
            $table->string('origin_code', 16);
            $table->string('destination_code', 16);
            $table->integer('weight_g');
            $table->bigInteger('cost');
            $table->smallInteger('etd_from')->nullable();
            $table->smallInteger('etd_to')->nullable();
            $table->string('awb_number', 32)->nullable()->unique();
            $table->string('status', 32)->default('pending');
            $table->string('label_path', 255)->nullable();
            $table->timestampTz('shipped_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->jsonb('raw_response')->nullable();
            $table->timestampsTz();

            $table->index('status');
        });

        DB::statement('ALTER TABLE shipments ADD CONSTRAINT shipments_cost_check CHECK (cost >= 0 AND weight_g > 0)');
        DB::statement("ALTER TABLE shipments ADD CONSTRAINT shipments_status_check CHECK (status IN ('pending','awb_created','in_transit','delivered','delivery_failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
