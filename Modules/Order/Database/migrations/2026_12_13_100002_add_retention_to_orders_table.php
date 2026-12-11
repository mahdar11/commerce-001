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
        // NFR-10: pesanan milik akun yang dihapus diarsipkan, lalu data pribadinya dihapus setelah masa simpan.
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestampTz('archived_at')->nullable();
            $table->timestampTz('personal_data_erased_at')->nullable();
        });
        // Akun yang terlanjur dihapus sebelum ada arsip.
        DB::statement('UPDATE orders SET archived_at = customers.deleted_at FROM customers WHERE customers.id = orders.customer_id AND customers.deleted_at IS NOT NULL');
        DB::statement('CREATE INDEX orders_awaiting_erasure_idx ON orders (created_at) WHERE archived_at IS NOT NULL AND personal_data_erased_at IS NULL');
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['archived_at', 'personal_data_erased_at']);
        });
    }
};
