<?php

declare(strict_types=1);

/**
 * Test Inertia tidak memeriksa keberadaan komponen halaman, jadi file Svelte tiap halaman
 * yang dirender server Inventory diverifikasi di sini secara eksplisit.
 */
it('has a Svelte file for every Inventory page component the server renders', function () {
    $base = dirname(__DIR__, 2).'/resources/js/pages';

    foreach (['Admin/Stock/Index', 'Admin/Stock/Show'] as $page) {
        expect(file_exists("{$base}/{$page}.svelte"))->toBeTrue("Halaman {$page} belum ada.");
    }
});
