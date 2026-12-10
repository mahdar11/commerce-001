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
        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained('payments');
            $table->string('provider', 16);
            $table->string('event_id', 64);
            $table->string('status', 32);
            $table->boolean('token_valid');
            $table->string('ip', 45)->nullable();
            $table->jsonb('payload')->nullable();
            $table->string('result', 32)->nullable();
            $table->timestampTz('processed_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        // ERD: unik (provider, event_id, status) agar callback ganda tidak diproses dua kali.
        // Hanya untuk token valid: callback palsu dengan id invoice asli tidak boleh "memakai" slot
        // callback asli dari Xendit.
        DB::statement('CREATE UNIQUE INDEX payment_webhook_logs_valid_unique ON payment_webhook_logs (provider, event_id, status) WHERE token_valid');
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_logs');
    }
};
