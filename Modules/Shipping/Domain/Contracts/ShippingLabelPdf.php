<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

final readonly class ShippingLabelPdf
{
    public function __construct(
        public string $content,
        public string $filename,
    ) {}
}
