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
        Schema::create('reseller_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('store_name', 120);
            $table->string('city', 80);
            $table->string('store_url', 255)->nullable();
            $table->integer('monthly_estimate')->nullable();
            $table->string('status', 16)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('admin_users');
            $table->timestampTz('reviewed_at')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestampsTz();

            $table->index(['status', 'created_at']);
            $table->index('customer_id');
        });
        DB::statement("ALTER TABLE reseller_applications ADD CONSTRAINT reseller_applications_status_check CHECK (status IN ('pending','approved','rejected','revoked'))");
        DB::statement("CREATE UNIQUE INDEX reseller_applications_one_pending ON reseller_applications (customer_id) WHERE status = 'pending'");
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_applications');
    }
};
