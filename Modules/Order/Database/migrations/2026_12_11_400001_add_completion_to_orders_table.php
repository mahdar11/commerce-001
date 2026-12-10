<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FSD §6 AutoCompleteOrders: order diterima > 3 hari tanpa komplain menjadi selesai. Komplain
 * dicatat CS sebagai "tahan" (completion_held_*) sampai fitur retur hadir di Fase 2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('completion_held_at')->nullable();
            $table->string('completion_hold_reason', 255)->nullable();
            $table->unsignedBigInteger('completion_held_by')->nullable();
        });

        // Pemindaian harian hanya melihat order diterima yang tidak ditahan.
        DB::statement("CREATE INDEX orders_auto_complete_idx ON orders (delivered_at) WHERE status = 'delivered' AND completion_held_at IS NULL");

        DB::statement(<<<'SQL'
            UPDATE orders SET delivered_at = h.at
            FROM (SELECT order_id, max(created_at) AS at FROM order_status_histories WHERE to_status = 'delivered' GROUP BY order_id) h
            WHERE h.order_id = orders.id AND orders.delivered_at IS NULL
            SQL);
        DB::statement(<<<'SQL'
            UPDATE orders SET completed_at = h.at
            FROM (SELECT order_id, max(created_at) AS at FROM order_status_histories WHERE to_status = 'completed' GROUP BY order_id) h
            WHERE h.order_id = orders.id AND orders.completed_at IS NULL
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS orders_auto_complete_idx');
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['delivered_at', 'completed_at', 'completion_held_at', 'completion_hold_reason', 'completion_held_by']);
        });
    }
};
