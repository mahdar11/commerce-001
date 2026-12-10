<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\ValueObjects;

use InvalidArgumentException;

/**
 * SKU unik global: <KODE-PRODUK>-<WARNA>-<UKURAN>, mis. MKN-0012-HTM-L (FSD bagian 2).
 */
final readonly class Sku
{
    private const MAX_LENGTH = 64;

    private function __construct(public string $value) {}

    /**
     * @param  list<string>  $segments  kode nilai atribut, sudah berurutan (warna, ukuran, lainnya)
     */
    public static function compose(string $productCode, array $segments): self
    {
        if (preg_match('/^[A-Z0-9]+(-[A-Z0-9]+)*$/', $productCode) !== 1) {
            throw new InvalidArgumentException("Kode produk tidak valid: \"{$productCode}\".");
        }

        foreach ($segments as $segment) {
            if (preg_match('/^[A-Z0-9]+$/', $segment) !== 1) {
                throw new InvalidArgumentException("Kode atribut SKU tidak valid: \"{$segment}\".");
            }
        }

        $value = implode('-', [$productCode, ...$segments]);

        if (strlen($value) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('SKU melebihi '.self::MAX_LENGTH." karakter: \"{$value}\".");
        }

        return new self($value);
    }
}
