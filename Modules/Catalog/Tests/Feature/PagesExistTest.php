<?php

declare(strict_types=1);

/**
 * Test Inertia tidak memeriksa keberadaan komponen halaman, jadi file Svelte tiap halaman
 * yang dirender server Catalog diverifikasi di sini secara eksplisit.
 */
it('has a Svelte file for every Catalog page component the server renders', function () {
    $base = dirname(__DIR__, 2).'/resources/js/pages';

    foreach (['Home', 'Category/Show', 'Search/Index', 'Product/Show', 'Admin/Products/Index', 'Admin/Products/Create', 'Admin/Products/Edit', 'Admin/Products/GroupPrices', 'Admin/Categories/Index', 'Admin/Categories/Create', 'Admin/Categories/Edit', 'Admin/SizeCharts/Index', 'Admin/SizeCharts/Create', 'Admin/SizeCharts/Edit', 'Admin/Attributes/Index', 'Brand/Show', 'Tag/Show', 'Admin/Brands/Index', 'Admin/Brands/Create', 'Admin/Brands/Edit', 'Admin/Tags/Index', 'Admin/Tags/Create', 'Admin/Tags/Edit'] as $page) {
        expect(file_exists("{$base}/{$page}.svelte"))->toBeTrue("Halaman {$page} belum ada.");
    }
});
