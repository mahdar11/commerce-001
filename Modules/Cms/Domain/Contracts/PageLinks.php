<?php

declare(strict_types=1);

namespace Modules\Cms\Domain\Contracts;

/** Halaman yang sudah tayang, untuk footer toko dan tautan persetujuan di form daftar. */
interface PageLinks
{
    /** @return list<PageLink> urut judul */
    public function published(): array;

    /** Dipanggil setelah halaman berubah. */
    public function forget(): void;
}
