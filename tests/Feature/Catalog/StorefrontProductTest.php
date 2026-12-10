<?php

declare(strict_types=1);

use Modules\Catalog\Infrastructure\Models\Product;

it('shows an active product on the storefront page', function () {
    Product::factory()->create(['name' => 'Mukena Hitam', 'slug' => 'mukena-hitam', 'status' => 'active']);

    $this->get('/p/mukena-hitam')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Product/Show')
            ->where('product.slug', 'mukena-hitam'));
});

it('hides a draft product from the storefront with 404 (AC-12)', function () {
    Product::factory()->create(['slug' => 'mukena-draft', 'status' => 'draft']);

    $this->get('/p/mukena-draft')->assertNotFound();
});

it('hides an archived product from the storefront with 404', function () {
    Product::factory()->create(['slug' => 'mukena-lama', 'status' => 'archived']);

    $this->get('/p/mukena-lama')->assertNotFound();
});
