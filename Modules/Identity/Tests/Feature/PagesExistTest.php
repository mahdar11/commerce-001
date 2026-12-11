<?php

/**
 * Inertia test helper hanya mencari halaman di resources/js/Pages, jadi keberadaan
 * komponen Svelte tiap modul diverifikasi di sini secara eksplisit.
 */
it('has a Svelte file for every Identity page component the server renders', function () {
    $base = dirname(__DIR__, 2).'/resources/js/pages';

    foreach (['Auth/AdminLogin', 'Auth/TwoFactorChallenge', 'Auth/TwoFactorSetup', 'Auth/SetPassword', 'Admin/Users/Index', 'Admin/Users/Create', 'Admin/Users/Edit'] as $page) {
        expect(file_exists("{$base}/{$page}.svelte"))->toBeTrue("Halaman {$page} belum ada.");
    }
});
