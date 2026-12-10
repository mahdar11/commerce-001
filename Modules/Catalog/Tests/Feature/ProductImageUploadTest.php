<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Domain\Exceptions\InvalidProductImage;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Services\ProductImageUploader;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(function () {
    config(['catalog.images.disk' => 'catalog-images']);
    $this->disk = Storage::fake('catalog-images');
    $this->uploader = app(ProductImageUploader::class);
    $this->product = Product::factory()->create(['name' => 'Gamis Navy']);
});

function storedMime(string $bytes): string
{
    return (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
}

/** Signature PNG + chunk IHDR saja, tanpa data piksel (CRC tidak dicek oleh getimagesize). */
function pngHeader(int $width, int $height): string
{
    return "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', $width, $height)."\x08\x02\x00\x00\x00".pack('N', 0);
}

it('stores photos re-encoded as webp under a random name (T11)', function () {
    $first = $this->uploader->upload($this->product->id, UploadedFile::fake()->image('foto saya.jpg', 800, 1000));
    $second = $this->uploader->upload($this->product->id, UploadedFile::fake()->image('b.png', 600, 600), alt: 'Tampak belakang');

    expect($first->path)->toMatch('#^products/'.$this->product->id.'/[0-9a-z]{26}\.webp$#')
        ->and(storedMime($this->disk->get($first->path)))->toBe('image/webp')
        ->and($first->alt)->toBe('Gamis Navy')
        ->and($first->sort_order)->toBe(1)
        ->and($second->alt)->toBe('Tampak belakang')
        ->and($second->sort_order)->toBe(2);
});

it('scales photos down to the configured longest edge', function () {
    config(['catalog.images.max_edge' => 2000]);

    $image = $this->uploader->upload($this->product->id, UploadedFile::fake()->image('lebar.jpg', 3000, 1500));

    expect(array_slice(getimagesizefromstring($this->disk->get($image->path)) ?: [], 0, 2))->toBe([2000, 1000]);
});

it('drops bytes hidden after the image data', function () {
    $path = tempnam(sys_get_temp_dir(), 'img');
    $gd = imagecreatetruecolor(40, 40);
    imagejpeg($gd, $path);
    file_put_contents($path, '<?php system($_GET["c"]); ?>', FILE_APPEND);

    $image = $this->uploader->upload($this->product->id, new UploadedFile($path, 'foto.jpg', 'image/jpeg', null, true));

    expect($this->disk->get($image->path))->not->toContain('<?php');
});

it('binds a photo to a variant of the same product', function () {
    $variant = ProductVariant::factory()->for($this->product)->create();

    $image = $this->uploader->upload($this->product->id, UploadedFile::fake()->image('hitam.jpg'), variantId: $variant->id);

    expect($image->variant_id)->toBe($variant->id);
});

it('rejects unsafe or invalid uploads and stores nothing', function (Closure $file, Closure $setup, string $reason) {
    $setup();

    expect(fn () => $this->uploader->upload($this->product->id, $file()))->toThrow(InvalidProductImage::class, $reason);

    expect($this->disk->allFiles())->toBe([])
        ->and(ProductImage::count())->toBe(0);
})->with([
    'php disguised as jpg' => [fn () => UploadedFile::fake()->createWithContent('shell.php.jpg', '<?php echo 1;'), fn () => null, 'tidak didukung'],
    'svg with script' => [fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), fn () => null, 'tidak didukung'],
    'gif' => [fn () => UploadedFile::fake()->image('anim.gif'), fn () => null, 'tidak didukung'],
    'png header claiming a huge size' => [fn () => UploadedFile::fake()->createWithContent('bom.png', pngHeader(100_000, 100_000).str_repeat('x', 64)), fn () => null, 'piksel'],
    'corrupt png with a small valid header' => [fn () => UploadedFile::fake()->createWithContent('rusak.png', pngHeader(10, 10).str_repeat('x', 64)), fn () => null, 'rusak'],
    'too large' => [fn () => UploadedFile::fake()->image('besar.jpg')->size(6000), fn () => config(['catalog.images.max_kilobytes' => 5120]), 'melebihi 5120 KB'],
    'too many pixels' => [fn () => UploadedFile::fake()->image('bom.png', 20, 20), fn () => config(['catalog.images.max_pixels' => 100]), 'piksel'],
]);

it('rejects a variant that belongs to another product', function () {
    $other = ProductVariant::factory()->create();

    expect(fn () => $this->uploader->upload($this->product->id, UploadedFile::fake()->image('a.jpg'), variantId: $other->id))
        ->toThrow(InvalidProductImage::class);

    expect($this->disk->allFiles())->toBe([]);
});

it('lets the database refuse a photo bound to another product variant', function () {
    $other = ProductVariant::factory()->create();

    expect(fn () => DB::table('product_images')->insert([
        'product_id' => $this->product->id, 'variant_id' => $other->id, 'path' => 'products/x.webp',
        'alt' => 'x', 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]))->toThrow(QueryException::class, 'product_images_variant_belongs_to_product');
});
