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
        // Masa tunggu hapus akun (NFR-10). Null = akun aktif.
        Schema::table('customers', function (Blueprint $table): void {
            $table->timestampTz('deletion_scheduled_at')->nullable();
        });
        DB::statement('CREATE INDEX customers_deletion_due_idx ON customers (deletion_scheduled_at) WHERE deletion_scheduled_at IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn('deletion_scheduled_at');
        });
    }
};
