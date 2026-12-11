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
        // ERD: halaman statis CMS (FR-16). Body berupa Markdown, dirender aman di server.
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 150);
            $table->text('body');
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 160)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestampsTz();

            $table->index('is_published');
        });

        // Kebijakan privasi dan S&K wajib ada (UU PDP, Google OAuth); dimulai sebagai draf.
        $now = now();
        foreach (['kebijakan-privasi' => 'Kebijakan Privasi', 'syarat-ketentuan' => 'Syarat & Ketentuan'] as $slug => $title) {
            DB::table('pages')->insertOrIgnore([
                'slug' => $slug,
                'title' => $title,
                'body' => (string) file_get_contents(__DIR__."/../../resources/pages/{$slug}.md"),
                'is_published' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
