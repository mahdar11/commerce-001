<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    config(['catalog.images.disk' => 'catalog-images']);
    $this->disk = Storage::fake('catalog-images');
    $this->product = Product::factory()->create(['name' => 'Gamis Navy', 'status' => 'draft']);
});

function photoAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** Foto yang sudah tersimpan, lengkap dengan file di disk. */
function storedPhoto(Product $product, int $sortOrder, ?int $variantId = null): ProductImage
{
    $image = ProductImage::factory()->for($product)->create([
        'path' => "products/{$product->id}/foto-{$sortOrder}.webp",
        'sort_order' => $sortOrder,
        'variant_id' => $variantId,
    ]);
    Storage::disk('catalog-images')->put($image->path, 'webp');

    return $image;
}

describe('upload', function () {
    it('uploads a photo from the product page (FR-04)', function () {
        $this->actingAs(photoAdmin(), 'admin')
            ->post("/admin/products/{$this->product->id}/images", [
                'image' => UploadedFile::fake()->image('depan.jpg', 800, 1000),
                'alt' => 'Tampak depan',
            ])
            ->assertRedirect("/admin/products/{$this->product->id}/edit")
            ->assertSessionHas('flash.success', 'Foto diunggah.');

        $image = ProductImage::sole();
        expect($image->alt)->toBe('Tampak depan')
            ->and($image->variant_id)->toBeNull();
        $this->disk->assertExists($image->path);
    });

    it('can tie the photo to a variant of the same product', function () {
        $variant = ProductVariant::factory()->for($this->product)->create();

        $this->actingAs(photoAdmin(), 'admin')
            ->post("/admin/products/{$this->product->id}/images", [
                'image' => UploadedFile::fake()->image('navy.jpg', 600, 600),
                'variant_id' => $variant->id,
            ])
            ->assertSessionHasNoErrors();

        expect(ProductImage::sole()->variant_id)->toBe($variant->id);
    });

    it('shows the reason when the file is not an acceptable image (T11)', function () {
        $this->actingAs(photoAdmin(), 'admin')
            ->post("/admin/products/{$this->product->id}/images", [
                'image' => UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo 1;'),
            ])
            ->assertSessionHasErrors(['image' => 'Jenis file text/x-php tidak didukung. Gunakan image/jpeg, image/png, image/webp.']);

        expect(ProductImage::count())->toBe(0)
            ->and($this->disk->allFiles())->toBe([]);
    });

    it('validates the upload input', function (Closure $input, string $field) {
        $this->actingAs(photoAdmin(), 'admin')
            ->post("/admin/products/{$this->product->id}/images", $input($this))
            ->assertSessionHasErrors($field);

        expect(ProductImage::count())->toBe(0);
    })->with([
        'missing file' => [fn () => [], 'image'],
        'file too large' => [fn () => ['image' => UploadedFile::fake()->image('a.jpg')->size(6000)], 'image'],
        'alt too long' => [fn () => ['image' => UploadedFile::fake()->image('a.jpg'), 'alt' => str_repeat('a', 161)], 'alt'],
        'variant of another product' => [fn () => [
            'image' => UploadedFile::fake()->image('a.jpg'),
            'variant_id' => ProductVariant::factory()->create()->id,
        ], 'variant_id'],
    ]);
});

describe('details', function () {
    it('updates the alt text and variant of a photo', function () {
        $image = storedPhoto($this->product, 1);
        $variant = ProductVariant::factory()->for($this->product)->create();

        $this->actingAs(photoAdmin(), 'admin')
            ->patch("/admin/images/{$image->id}", ['alt' => '  Detail kancing  ', 'variant_id' => $variant->id])
            ->assertRedirect("/admin/products/{$this->product->id}/edit")
            ->assertSessionHas('flash.success', 'Foto disimpan.');

        expect($image->fresh())
            ->alt->toBe('Detail kancing')
            ->variant_id->toBe($variant->id);
    });

    it('rejects a variant from another product and an empty alt text', function () {
        $image = storedPhoto($this->product, 1);

        $this->actingAs(photoAdmin(), 'admin')
            ->patch("/admin/images/{$image->id}", ['alt' => ' ', 'variant_id' => ProductVariant::factory()->create()->id])
            ->assertSessionHasErrors(['alt', 'variant_id']);

        expect($image->fresh()->variant_id)->toBeNull();
    });
});

describe('order', function () {
    it('saves a new photo order', function () {
        [$a, $b, $c] = [storedPhoto($this->product, 1), storedPhoto($this->product, 2), storedPhoto($this->product, 3)];

        $this->actingAs(photoAdmin(), 'admin')
            ->put("/admin/products/{$this->product->id}/images/order", ['ids' => [$c->id, $a->id, $b->id]])
            ->assertRedirect("/admin/products/{$this->product->id}/edit")
            ->assertSessionHasNoErrors();

        expect(ProductImage::orderBy('sort_order')->pluck('id')->all())->toBe([$c->id, $a->id, $b->id])
            ->and(ProductImage::orderBy('sort_order')->pluck('sort_order')->all())->toBe([1, 2, 3]);
    });

    it('rejects an order that does not list exactly the photos of the product', function (Closure $ids) {
        $a = storedPhoto($this->product, 1);
        $b = storedPhoto($this->product, 2);
        $foreign = storedPhoto(Product::factory()->create(), 1);

        $this->actingAs(photoAdmin(), 'admin')
            ->put("/admin/products/{$this->product->id}/images/order", ['ids' => $ids($a, $b, $foreign)])
            ->assertSessionHasErrors('image');

        expect($a->fresh()->sort_order)->toBe(1)
            ->and($b->fresh()->sort_order)->toBe(2)
            ->and($foreign->fresh()->sort_order)->toBe(1);
    })->with([
        'missing a photo' => [fn ($a, $b, $foreign) => [$b->id]],
        'photo of another product' => [fn ($a, $b, $foreign) => [$b->id, $a->id, $foreign->id]],
        'duplicate' => [fn ($a, $b, $foreign) => [$b->id, $b->id]],
    ]);
});

describe('delete', function () {
    it('deletes the photo and its file', function () {
        $keep = storedPhoto($this->product, 1);
        $image = storedPhoto($this->product, 2);

        $this->actingAs(photoAdmin(), 'admin')
            ->delete("/admin/images/{$image->id}")
            ->assertRedirect("/admin/products/{$this->product->id}/edit")
            ->assertSessionHas('flash.success', 'Foto dihapus.');

        expect(ProductImage::pluck('id')->all())->toBe([$keep->id]);
        $this->disk->assertMissing($image->path);
        $this->disk->assertExists($keep->path);
    });

    it('keeps the last photo of an active product (FSD §2)', function () {
        $this->product->update(['status' => 'active']);
        $image = storedPhoto($this->product, 1);

        $this->actingAs(photoAdmin(), 'admin')
            ->delete("/admin/images/{$image->id}")
            ->assertSessionHasErrors(['image' => 'Produk aktif harus punya minimal satu foto. Unggah foto pengganti dulu.']);

        expect(ProductImage::count())->toBe(1);
        $this->disk->assertExists($image->path);
    });
});

it('lists the photos in order on the edit page', function () {
    $second = storedPhoto($this->product, 2);
    $first = storedPhoto($this->product, 1);

    $this->actingAs(photoAdmin(), 'admin')
        ->get("/admin/products/{$this->product->id}/edit")
        ->assertInertia(fn ($page) => $page
            ->has('images', 2)
            ->where('images.0.id', $first->id)
            ->where('images.1.id', $second->id)
            ->where('images.0.url', Storage::disk('catalog-images')->url($first->path))
            ->has('images.0', fn ($image) => $image->hasAll(['id', 'url', 'alt', 'variant_id']))
        );
});

it('is only for admins who manage the catalog (FSD §8)', function () {
    $image = storedPhoto($this->product, 1);
    $admin = photoAdmin(AdminRole::OrderAdmin);

    $this->actingAs($admin, 'admin')
        ->post("/admin/products/{$this->product->id}/images", ['image' => UploadedFile::fake()->image('a.jpg')])
        ->assertForbidden();
    $this->actingAs($admin, 'admin')->patch("/admin/images/{$image->id}", ['alt' => 'x'])->assertForbidden();
    $this->actingAs($admin, 'admin')->put("/admin/products/{$this->product->id}/images/order", ['ids' => [$image->id]])->assertForbidden();
    $this->actingAs($admin, 'admin')->delete("/admin/images/{$image->id}")->assertForbidden();

    expect(ProductImage::count())->toBe(1)
        ->and($image->fresh()->alt)->toBe('Foto produk');
});
