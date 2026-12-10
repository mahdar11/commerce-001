<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ERD: riwayat tracking per kiriman. Unik (shipment_id, occurred_at, description) agar
        // sinkron berulang tidak menggandakan event.
        Schema::create('shipment_trackings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->timestampTz('occurred_at');
            $table->string('code', 16)->nullable();
            $table->string('description', 255);
            $table->string('location', 120)->nullable();
            $table->jsonb('raw')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['shipment_id', 'occurred_at', 'description']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_trackings');
    }
};
