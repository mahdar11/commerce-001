<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Laporan penjualan (FR-17) menyaring menurut waktu bayar.
        DB::statement('CREATE INDEX orders_paid_at_idx ON orders (paid_at) WHERE paid_at IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS orders_paid_at_idx');
    }
};
