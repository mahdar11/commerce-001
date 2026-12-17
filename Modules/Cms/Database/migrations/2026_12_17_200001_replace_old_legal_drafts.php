<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Draf S&K dan privasi yang masih memakai teks lama diganti, juga bila admin pernah menyimpannya.
     * Teks baru hanya punya satu penanda [ISI: …], jadi draf yang sudah baru dan halaman tayang tidak disentuh.
     */
    public function up(): void
    {
        $drafts = DB::table('pages')
            ->whereIn('slug', ['kebijakan-privasi', 'syarat-ketentuan'])
            ->where('is_published', false)
            ->get(['id', 'slug', 'body']);

        foreach ($drafts as $draft) {
            $body = (string) $draft->body;
            if (! str_contains($body, '> **Draf.**') && substr_count($body, '[ISI:') < 2) {
                continue;
            }

            DB::table('pages')->where('id', $draft->id)->update([
                'body' => (string) file_get_contents(__DIR__."/../../resources/pages/{$draft->slug}.md"),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Teks lama tidak dikembalikan.
    }
};
