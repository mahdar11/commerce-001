<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Komplain pembeli atas pesanan yang sudah diterima, diajukan dari akunnya dalam masa komplain.
 * Satu komplain per pesanan; selama belum diselesaikan admin, pesanan tidak selesai otomatis.
 * Retur dan refund (FR-19) menyusul di Fase 2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_complaints', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('customer_id');
            $table->string('category', 32);
            $table->string('description', 1000);
            $table->timestampTz('created_at');
            $table->timestampTz('resolved_at')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->string('resolution_note', 500)->nullable();
        });

        DB::statement("ALTER TABLE order_complaints ADD CONSTRAINT order_complaints_category_check CHECK (category IN ('not_received','wrong_size','wrong_item','damaged','missing_item','other'))");
        // Daftar "Komplain" di admin: yang belum diselesaikan.
        DB::statement('CREATE INDEX order_complaints_open_idx ON order_complaints (created_at) WHERE resolved_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_complaints');
    }
};
