<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalog\Domain\Exceptions\BrandInUse;
use Modules\Catalog\Domain\Exceptions\InvalidProductImage;
use Modules\Catalog\Infrastructure\Models\Brand;
use Modules\Catalog\Infrastructure\Models\Product;
use RuntimeException;
use Throwable;

/**
 * Tambah, ubah, dan hapus brand (FR-04). Logo melewati pemeriksaan yang sama dengan foto produk
 * (T11), di-re-encode ke WebP maksimal 400 px, dan disimpan dengan nama acak.
 */
final class BrandEditor
{
    private const LOGO_EDGE = 400;

    public function __construct(
        private readonly ProductImageUploader $images,
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /** @throws InvalidProductImage */
    public function create(string $name, string $slug, ?UploadedFile $logo): Brand
    {
        $path = $logo === null ? null : $this->storeLogo($logo);

        try {
            return Brand::create(['name' => $name, 'slug' => $slug, 'logo_path' => $path]);
        } catch (Throwable $e) {
            $this->deleteLogo($path);

            throw $e;
        }
    }

    /**
     * Logo baru menggantikan yang lama; $removeLogo tanpa logo baru menghapusnya.
     *
     * @throws InvalidProductImage
     */
    public function update(Brand $brand, string $name, string $slug, ?UploadedFile $logo, bool $removeLogo): Brand
    {
        $old = $brand->logo_path;
        $path = $logo === null ? ($removeLogo ? null : $old) : $this->storeLogo($logo);

        try {
            $brand->update(['name' => $name, 'slug' => $slug, 'logo_path' => $path]);
        } catch (Throwable $e) {
            if ($path !== $old) {
                $this->deleteLogo($path);
            }

            throw $e;
        }

        if ($old !== $path) {
            $this->deleteLogo($old);
        }

        return $brand;
    }

    public function delete(Brand $brand): void
    {
        DB::transaction(function () use ($brand): void {
            Brand::query()->whereKey($brand->id)->lockForUpdate()->firstOrFail();

            $products = Product::withTrashed()->where('brand_id', $brand->id)->count();
            if ($products > 0) {
                throw BrandInUse::byProducts($products);
            }

            $brand->delete();
        });

        $this->deleteLogo($brand->logo_path);
    }

    private function storeLogo(UploadedFile $logo): string
    {
        $bytes = $this->images->safeWebp($logo, self::LOGO_EDGE);
        $path = 'brands/'.strtolower((string) Str::ulid()).'.webp';

        if (! $this->disk()->put($path, $bytes, ['visibility' => 'public', 'ContentType' => 'image/webp'])) {
            throw new RuntimeException("Gagal menyimpan logo ke {$path}.");
        }

        return $path;
    }

    private function deleteLogo(?string $path): void
    {
        if ($path !== null) {
            $this->disk()->delete($path);
        }
    }

    private function disk(): Filesystem
    {
        return $this->storage->disk((string) $this->config->get('catalog.images.disk'));
    }
}
