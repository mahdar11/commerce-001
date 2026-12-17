<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Services\ProductImageManager;
use Modules\Catalog\Infrastructure\Services\ProductImageUploader;

/*
 * Foto kecil untuk kartu, kategori, dan keranjang (NFR kecepatan): berkas penuh hanya dipakai
 * sebagai foto utama di halaman produk.
 */
beforeEach(function () {
    config(['catalog.images.disk' => 'catalog-images', 'catalog.images.thumb_edge' => 1000]);
    $this->disk = Storage::fake('catalog-images');
    $this->product = Product::factory()->create(['status' => 'active', 'published_at' => now()]);
    ProductVariant::factory()->for($this->product)->create();
});

function uploadPhoto(Product $product, int $width = 1500, int $height = 2000): ProductImage
{
    return app(ProductImageUploader::class)->upload($product->id, UploadedFile::fake()->image('foto.jpg', $width, $height));
}

/** @return array{int, int} */
function storedSize(string $bytes): array
{
    $size = getimagesizefromstring($bytes) ?: [0, 0];

    return [$size[0], $size[1]];
}

it('stores a small version next to every uploaded photo', function () {
    $image = uploadPhoto($this->product);

    expect($image->thumb_path)->toBe(str_replace('.webp', '-kecil.webp', $image->path))
        ->and(storedSize($this->disk->get($image->path)))->toBe([1500, 2000])
        ->and(storedSize($this->disk->get($image->thumb_path)))->toBe([750, 1000]);
});

it('does not enlarge a photo that is already small', function () {
    $image = uploadPhoto($this->product, 400, 500);

    expect(storedSize($this->disk->get($image->thumb_path)))->toBe([400, 500]);
});

it('deletes both files with the photo', function () {
    $image = uploadPhoto($this->product);
    uploadPhoto($this->product);

    app(ProductImageManager::class)->delete($image);

    expect($this->disk->exists($image->path))->toBeFalse()
        ->and($this->disk->exists((string) $image->thumb_path))->toBeFalse()
        ->and($this->disk->allFiles())->toHaveCount(2);
});

it('shows the small version on cards and the full photo on the product page', function () {
    $image = uploadPhoto($this->product);

    $this->get('/search')->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.image.url', $this->disk->url((string) $image->thumb_path)));
    $this->get("/p/{$this->product->slug}")->assertInertia(fn (Assert $page) => $page
        ->where('images.0.url', $this->disk->url($image->path))
        ->where('images.0.thumb_url', $this->disk->url((string) $image->thumb_path)));
});

it('falls back to the full photo until the small version exists', function () {
    $image = uploadPhoto($this->product);
    $image->update(['thumb_path' => null]);

    $this->get('/search')->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.image.url', $this->disk->url($image->path)));
});

it('makes the missing small versions of older photos and skips broken files', function () {
    $old = uploadPhoto($this->product);
    $this->disk->delete((string) $old->thumb_path);
    $old->update(['thumb_path' => null]);
    $done = uploadPhoto($this->product);
    $missing = ProductImage::query()->create(['product_id' => $this->product->id, 'path' => 'products/hilang.webp', 'alt' => 'x', 'sort_order' => 9]);

    $this->artisan('catalog:make-thumbnails')
        ->expectsOutputToContain('1 foto kecil dibuat, 1 dilewati.')
        ->assertSuccessful();

    expect(storedSize($this->disk->get((string) $old->refresh()->thumb_path)))->toBe([750, 1000])
        ->and($done->refresh()->thumb_path)->not->toBeNull()
        ->and($missing->refresh()->thumb_path)->toBeNull();

    $this->artisan('catalog:make-thumbnails')->expectsOutputToContain('0 foto kecil dibuat, 1 dilewati.');
});
