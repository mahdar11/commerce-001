<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use finfo;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalog\Domain\Exceptions\InvalidProductImage;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\SharedKernel\Domain\Contracts\ImageSanitizer;
use RuntimeException;
use SplFileInfo;
use Throwable;

/**
 * Upload foto produk (FSD bagian 2, threat model T11).
 *
 * Jenis file dikenali dari isinya (finfo), bukan dari ekstensi atau header klien. Ukuran file dan
 * jumlah piksel dibatasi sebelum gambar di-decode, lalu gambar di-re-encode ke WebP dan disimpan
 * dengan nama acak. Nama file asli tidak pernah dipakai.
 */
final class ProductImageUploader implements ImageSanitizer
{
    private const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(
        private readonly ImageReencoder $reencoder,
        private readonly ProductThumbnails $thumbnails,
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    public function upload(int $productId, UploadedFile $file, ?int $variantId = null, ?string $alt = null): ProductImage
    {
        $product = Product::query()->findOrFail($productId);

        if ($variantId !== null && ! ProductVariant::query()->whereKey($variantId)->where('product_id', $productId)->exists()) {
            throw InvalidProductImage::variantNotInProduct($variantId, $productId);
        }

        $bytes = $this->safeWebp($file);
        $disk = $this->storage->disk($this->setting('disk'));
        $path = "products/{$productId}/".strtolower((string) Str::ulid()).'.webp';

        if (! $disk->put($path, $bytes, ['visibility' => 'public', 'ContentType' => 'image/webp'])) {
            throw new RuntimeException("Gagal menyimpan foto ke {$path}.");
        }

        $thumbPath = null;

        try {
            $thumbPath = $this->thumbnails->make($path, $bytes);

            return DB::transaction(function () use ($product, $variantId, $path, $thumbPath, $alt): ProductImage {
                // Kunci produk agar dua upload bersamaan tidak mendapat sort_order yang sama.
                Product::query()->whereKey($product->id)->lockForUpdate()->first();

                return ProductImage::create([
                    'product_id' => $product->id,
                    'variant_id' => $variantId,
                    'path' => $path,
                    'thumb_path' => $thumbPath,
                    'alt' => Str::limit(trim((string) $alt) !== '' ? trim((string) $alt) : $product->name, 160, ''),
                    'sort_order' => (int) ProductImage::query()->where('product_id', $product->id)->max('sort_order') + 1,
                ]);
            });
        } catch (Throwable $e) {
            $disk->delete(array_filter([$path, $thumbPath]));

            throw $e;
        }
    }

    /**
     * Pemeriksaan isi file (jenis, ukuran, jumlah piksel) lalu re-encode ke WebP. Juga dipakai
     * untuk logo brand (sisi terpanjang lebih kecil) dan, lewat kontrak ImageSanitizer, banner beranda.
     *
     * @throws InvalidProductImage
     */
    public function safeWebp(SplFileInfo $file, ?int $maxEdge = null): string
    {
        $maxKilobytes = (int) $this->setting('max_kilobytes');
        $path = (string) $file->getRealPath();

        if ((int) $file->getSize() > $maxKilobytes * 1024) {
            throw InvalidProductImage::tooLarge($maxKilobytes);
        }

        // Dibaca langsung dari isi file. Jangan pakai getMimeType()/getClientMimeType(): nilainya
        // bisa berasal dari ekstensi atau header klien, tergantung implementasi UploadedFile.
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);

        if (! in_array($mime, self::ALLOWED_TYPES, true)) {
            throw InvalidProductImage::unsupportedType($mime, self::ALLOWED_TYPES);
        }

        $size = @getimagesize($path);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            throw InvalidProductImage::unreadable();
        }

        $maxPixels = (int) $this->setting('max_pixels');

        if ($maxPixels < $size[0] * $size[1]) {
            throw InvalidProductImage::tooManyPixels($size[0], $size[1], $maxPixels);
        }

        return $this->reencoder->toWebp($path, $maxEdge ?? (int) $this->setting('max_edge'), (int) $this->setting('quality'));
    }

    private function setting(string $key): mixed
    {
        return $this->config->get("catalog.images.{$key}");
    }
}
