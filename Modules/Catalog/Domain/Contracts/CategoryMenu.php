<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

/**
 * Menu kategori di header toko: kategori utama yang aktif beserta anak langsung yang aktif,
 * urut sort_order lalu nama.
 */
interface CategoryMenu
{
    /** @return list<MenuCategory> */
    public function tree(): array;
}
