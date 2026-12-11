<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;

/**
 * Perubahan pohon kategori ditolak. Pesan aman ditampilkan ke admin; field menentukan
 * di bagian form mana pesan muncul.
 */
final class InvalidCategoryChange extends DomainException
{
    private function __construct(string $message, public readonly string $field)
    {
        parent::__construct($message);
    }

    public static function parentLoop(): self
    {
        return new self('Kategori tidak bisa dipindah ke dirinya sendiri atau ke subkategorinya.', 'parent_id');
    }

    public static function hasChildren(): self
    {
        return new self('Kategori masih punya subkategori. Pindahkan atau hapus subkategorinya dulu.', 'category');
    }

    public static function hasProducts(int $count): self
    {
        return new self("Kategori masih dipakai {$count} produk. Pindahkan produknya dulu, atau nonaktifkan kategorinya.", 'category');
    }

    /** Dirujuk data modul lain (foreign key). */
    public static function inUse(): self
    {
        return new self('Kategori masih dipakai, mis. oleh voucher. Lepaskan dulu dari sana.', 'category');
    }
}
