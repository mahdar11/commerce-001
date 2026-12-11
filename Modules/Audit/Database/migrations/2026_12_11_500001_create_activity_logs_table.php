<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit admin (FR-20, ERD: append-only, retensi 1 tahun). Trigger menolak UPDATE, dan
 * DELETE hanya untuk baris yang sudah lewat 365 hari (audit:prune), sehingga isi log tidak bisa
 * diubah dari aplikasi, termasuk oleh kode yang keliru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('causer_type', 32)->nullable();
            $table->unsignedBigInteger('causer_id')->nullable();
            $table->string('event', 120);
            $table->string('subject_type', 64)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->jsonb('properties');
            $table->string('ip_address', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['causer_id', 'created_at']);
            $table->index(['event', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION activity_logs_append_only() RETURNS trigger AS $$
            BEGIN
                IF TG_OP = 'UPDATE' THEN
                    RAISE EXCEPTION 'activity_logs hanya boleh ditambah (append-only)';
                END IF;
                IF OLD.created_at > now() - interval '365 days' THEN
                    RAISE EXCEPTION 'activity_logs: hanya catatan lebih dari 365 hari yang boleh dihapus';
                END IF;
                RETURN OLD;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER activity_logs_append_only
                BEFORE UPDATE OR DELETE ON activity_logs
                FOR EACH ROW EXECUTE FUNCTION activity_logs_append_only();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        DB::unprepared('DROP FUNCTION IF EXISTS activity_logs_append_only()');
    }
};
