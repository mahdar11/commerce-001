<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use GdImage;
use Modules\Catalog\Domain\Exceptions\InvalidProductImage;

/**
 * Decode lalu encode ulang gambar ke WebP dengan GD. Hasilnya hanya berisi piksel:
 * metadata EXIF (termasuk lokasi GPS) dan byte tersembunyi (polyglot) terbuang.
 */
final class ImageReencoder
{
    public function toWebp(string $path, int $maxEdge, int $quality): string
    {
        return $this->bytesToWebp((string) file_get_contents($path), $maxEdge, $quality);
    }

    public function bytesToWebp(string $contents, int $maxEdge, int $quality): string
    {
        $image = $contents === '' ? false : @imagecreatefromstring($contents);

        if (! $image instanceof GdImage) {
            throw InvalidProductImage::unreadable();
        }

        try {
            imagepalettetotruecolor($image);
            $image = $this->fitWithin($image, $maxEdge);
            imagealphablending($image, false);
            imagesavealpha($image, true);

            ob_start();
            $encoded = imagewebp($image, null, $quality);
            $bytes = (string) ob_get_clean();
        } finally {
            imagedestroy($image);
        }

        if (! $encoded || $bytes === '') {
            throw InvalidProductImage::unreadable();
        }

        return $bytes;
    }

    private function fitWithin(GdImage $image, int $maxEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);

        if ($longest <= $maxEdge) {
            return $image;
        }

        $scale = $maxEdge / $longest;
        $scaled = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

        if (! $scaled instanceof GdImage) {
            throw InvalidProductImage::unreadable();
        }

        imagedestroy($image);

        return $scaled;
    }
}
