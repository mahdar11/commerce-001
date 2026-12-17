<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Isi draf S&K dan privasi yang baru. Halaman yang pernah diubah admin atau sudah tayang tidak disentuh. */
    public function up(): void
    {
        foreach (['kebijakan-privasi', 'syarat-ketentuan'] as $slug) {
            DB::table('pages')
                ->where('slug', $slug)
                ->where('is_published', false)
                ->whereColumn('updated_at', 'created_at')
                ->update([
                    'body' => (string) file_get_contents(__DIR__."/../../resources/pages/{$slug}.md"),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Teks lama tidak dikembalikan: draf bisa saja sudah diubah admin setelah migrasi ini.
    }
};
