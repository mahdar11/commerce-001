<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Modules\Catalog\Domain\Exceptions\InvalidProductImage;
use RuntimeException;

/** Versi kecil foto produk, disimpan di samping foto penuhnya. */
final class ProductThumbnails
{
    public function __construct(
        private readonly ImageReencoder $reencoder,
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /**
     * @param  string  $path  path foto penuh
     * @param  string  $webp  isi foto penuh yang sudah di-re-encode
     * @return string path foto kecil
     *
     * @throws InvalidProductImage
     */
    public function make(string $path, string $webp): string
    {
        $bytes = $this->reencoder->bytesToWebp(
            $webp,
            (int) $this->config->get('catalog.images.thumb_edge'),
            (int) $this->config->get('catalog.images.thumb_quality'),
        );
        $thumbPath = preg_replace('/\.webp$/', '', $path).'-kecil.webp';

        if (! $this->storage->disk((string) $this->config->get('catalog.images.disk'))->put($thumbPath, $bytes, ['visibility' => 'public', 'ContentType' => 'image/webp'])) {
            throw new RuntimeException("Gagal menyimpan foto kecil ke {$thumbPath}.");
        }

        return $thumbPath;
    }
}
