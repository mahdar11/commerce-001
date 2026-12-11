<?php

declare(strict_types=1);

namespace Modules\Cms\Domain\Contracts;

interface HomeBanners
{
    /** @return list<HomeBanner> banner beranda yang sedang tayang, sesuai urutan tampil */
    public function live(): array;
}
