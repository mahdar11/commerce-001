<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Services;

use Illuminate\Support\Str;

/**
 * Markdown → HTML untuk halaman statis. HTML mentah di dalam Markdown dibuang dan tautan
 * javascript:/data: tidak dibuat, jadi akun admin yang dibobol tidak bisa menyisipkan skrip ke
 * halaman toko (T7). Hasilnya aman dirender dengan {@html} di Svelte.
 */
final class MarkdownRenderer
{
    public function toHtml(string $markdown): string
    {
        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
    }
}
