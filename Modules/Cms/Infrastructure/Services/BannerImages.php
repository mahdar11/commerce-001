<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Modules\SharedKernel\Domain\Contracts\ImageSanitizer;
use Modules\SharedKernel\Domain\Exceptions\UnsafeImage;
use RuntimeException;

/** File gambar banner: diperiksa dan di-re-encode (T11), disimpan dengan nama acak di disk foto toko. */
final class BannerImages
{
    public function __construct(
        private readonly ImageSanitizer $sanitizer,
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /** @throws UnsafeImage */
    public function store(UploadedFile $image): string
    {
        $bytes = $this->sanitizer->safeWebp($image);
        $path = 'banners/'.strtolower((string) Str::ulid()).'.webp';

        if (! $this->disk()->put($path, $bytes, ['visibility' => 'public', 'ContentType' => 'image/webp'])) {
            throw new RuntimeException("Gagal menyimpan banner ke {$path}.");
        }

        return $path;
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }

    public function url(string $path): string
    {
        return $this->disk()->url($path);
    }

    private function disk(): FilesystemAdapter
    {
        $disk = $this->storage->disk((string) $this->config->get('catalog.images.disk'));
        assert($disk instanceof FilesystemAdapter);

        return $disk;
    }
}
