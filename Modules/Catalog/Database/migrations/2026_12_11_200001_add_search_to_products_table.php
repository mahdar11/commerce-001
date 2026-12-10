<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        // ERD: search_vector (tsvector, bahasa simple). Kolom generated supaya selalu sesuai nama
        // dan kode produk tanpa trigger. Deskripsi belum ada di tabel; kategori dan SKU dicari lewat join.
        DB::statement(<<<'SQL'
            ALTER TABLE products ADD COLUMN search_vector tsvector
            GENERATED ALWAYS AS (to_tsvector('simple', coalesce(name, '') || ' ' || coalesce(code, ''))) STORED
            SQL);
        DB::statement('CREATE INDEX products_search_vector_index ON products USING gin (search_vector)');
        // Salah ketik (word_similarity) memakai indeks trigram.
        DB::statement('CREATE INDEX products_name_trgm_index ON products USING gin (name gin_trgm_ops)');
        DB::statement('CREATE INDEX products_listing_index ON products (category_id, status, published_at DESC)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS products_listing_index');
        DB::statement('DROP INDEX IF EXISTS products_name_trgm_index');
        DB::statement('DROP INDEX IF EXISTS products_search_vector_index');
        DB::statement('ALTER TABLE products DROP COLUMN IF EXISTS search_vector');
    }
};
