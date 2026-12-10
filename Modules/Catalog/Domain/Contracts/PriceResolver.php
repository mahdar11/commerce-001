<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Satu-satunya sumber harga jual (aturan 2 di CLAUDE.md). Nilai harga dari klien tidak pernah dipakai.
 */
interface PriceResolver
{
    /**
     * Harga satuan untuk semua baris sekaligus, karena tier reseller bergantung pada jumlah
     * gabungan per produk.
     *
     * @param  list<PriceLine>  $lines
     * @param  int|null  $customerId  pembeli yang login; null untuk tamu (selalu harga retail)
     * @return array<int, Money> dikunci variant id
     */
    public function unitPrices(array $lines, ?int $customerId): array;
}
