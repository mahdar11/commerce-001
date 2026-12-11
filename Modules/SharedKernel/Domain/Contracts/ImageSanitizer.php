<?php

declare(strict_types=1);

namespace Modules\SharedKernel\Domain\Contracts;

use Modules\SharedKernel\Domain\Exceptions\UnsafeImage;
use SplFileInfo;

/**
 * Pemeriksaan gambar unggahan (T11) yang dipakai semua modul: jenis file dari isinya, ukuran,
 * dan jumlah piksel, lalu re-encode ke WebP. Implementasinya ada di modul Catalog.
 */
interface ImageSanitizer
{
    /**
     * @param  int|null  $maxEdge  sisi terpanjang dalam piksel; null = batas bawaan
     * @return string isi file WebP
     *
     * @throws UnsafeImage
     */
    public function safeWebp(SplFileInfo $file, ?int $maxEdge = null): string;
}
