<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Resi JNE yang gagal dibuat setelah semua percobaan (AC-06): ditampilkan ke admin untuk input manual.
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('awb_error', 255)->nullable()->after('awb_number');
            $table->timestampTz('awb_failed_at')->nullable()->after('awb_error');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['awb_error', 'awb_failed_at']);
        });
    }
};
