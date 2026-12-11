<?php

declare(strict_types=1);

namespace Modules\Cms\Domain\Contracts;

final readonly class HomeBanner
{
    public function __construct(
        /** Juga menjadi teks alternatif gambar. */
        public string $title,
        public string $imageUrl,
        /** Path di toko ini, mis. /t/lebaran. */
        public ?string $linkUrl,
    ) {}

    /** @return array{title: string, image_url: string, link_url: string|null} */
    public function toArray(): array
    {
        return ['title' => $this->title, 'image_url' => $this->imageUrl, 'link_url' => $this->linkUrl];
    }
}
