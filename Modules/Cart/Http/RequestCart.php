<?php

declare(strict_types=1);

namespace Modules\Cart\Http;

use Illuminate\Http\Request;
use Modules\Cart\Domain\Contracts\CurrentCart;
use Modules\Cart\Infrastructure\Services\CartManager;

/** Dipanggil di setiap halaman toko, jadi hanya menjumlah qty tanpa menghitung harga dan stok. */
final class RequestCart implements CurrentCart
{
    public function __construct(
        private readonly Request $request,
        private readonly CartOwnerResolver $owners,
        private readonly CartManager $carts,
    ) {}

    public function pieces(): int
    {
        return (int) $this->carts->find($this->owners->resolve($this->request))?->items()->sum('qty');
    }
}
