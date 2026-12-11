<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use Modules\SharedKernel\Domain\Exceptions\UnsafeImage;

/**
 * Foto produk ditolak (threat model T11). Pesan aman ditampilkan ke admin.
 */
final class InvalidProductImage extends UnsafeImage
{
    /**
     * @param  list<string>  $allowed
     */
    public static function unsupportedType(string $mime, array $allowed): self
    {
        return new self("Jenis file {$mime} tidak didukung. Gunakan ".implode(', ', $allowed).'.');
    }

    public static function tooLarge(int $maxKilobytes): self
    {
        return new self("Ukuran foto melebihi {$maxKilobytes} KB.");
    }

    public static function tooManyPixels(int $width, int $height, int $maxPixels): self
    {
        return new self("Resolusi foto {$width}×{$height} melebihi batas {$maxPixels} piksel.");
    }

    public static function unreadable(): self
    {
        return new self('File foto rusak atau tidak bisa dibaca.');
    }

    public static function variantNotInProduct(int $variantId, int $productId): self
    {
        return new self("Varian {$variantId} bukan milik produk {$productId}.");
    }

    public static function lastPhotoOfActiveProduct(): self
    {
        return new self('Produk aktif harus punya minimal satu foto. Unggah foto pengganti dulu.');
    }

    public static function orderMismatch(): self
    {
        return new self('Urutan foto tidak cocok dengan foto produk saat ini. Muat ulang halaman lalu coba lagi.');
    }
}
