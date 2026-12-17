<?php

declare(strict_types=1);

namespace Modules\Catalog\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Services\ProductThumbnails;
use Throwable;

/** Melengkapi foto kecil untuk foto yang diunggah sebelum fitur ini ada. Aman dijalankan ulang. */
final class MakeThumbnails extends Command
{
    protected $signature = 'catalog:make-thumbnails';

    protected $description = 'Buat versi kecil foto produk yang belum memilikinya';

    public function handle(ProductThumbnails $thumbnails, FilesystemManager $storage, Config $config): int
    {
        $disk = $storage->disk((string) $config->get('catalog.images.disk'));
        $made = 0;
        $skipped = 0;

        foreach (ProductImage::query()->whereNull('thumb_path')->lazyById(50) as $image) {
            // Satu file rusak tidak boleh menghentikan sisanya; foto itu tetap tampil dari berkas penuh.
            try {
                $webp = $disk->get($image->path);
                if ($webp === null) {
                    $this->warn("File foto #{$image->id} tidak ditemukan.");
                    $skipped++;

                    continue;
                }
                $image->update(['thumb_path' => $thumbnails->make($image->path, $webp)]);
                $made++;
            } catch (Throwable $e) {
                report($e);
                $this->warn("Foto #{$image->id} gagal diproses.");
                $skipped++;
            }
        }

        $this->info("{$made} foto kecil dibuat, {$skipped} dilewati.");

        return self::SUCCESS;
    }
}
