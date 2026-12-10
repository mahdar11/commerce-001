<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

/** Nomor resi (AWB) yang diterbitkan kurir. */
final readonly class IssuedAwb
{
    /**
     * @param  array<mixed>  $response  respons kurir untuk arsip (tanpa kredensial)
     */
    public function __construct(
        public string $number,
        public array $response,
    ) {}
}
