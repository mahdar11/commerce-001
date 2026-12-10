<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

/** Pilihan layanan untuk satu kiriman, beserta data yang disimpan sebagai snapshot shipments. */
final readonly class ShippingQuotes
{
    /**
     * @param  list<ShippingQuote>  $options  termurah dulu
     * @param  int  $weightG  berat kiriman: barang + packing
     */
    public function __construct(
        public array $options,
        public int $weightG,
        public string $originCode,
        public string $destinationCode,
    ) {}

    public function find(string $service): ?ShippingQuote
    {
        foreach ($this->options as $option) {
            if ($option->service === $service) {
                return $option;
            }
        }

        return null;
    }
}
