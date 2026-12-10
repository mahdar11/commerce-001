<?php

declare(strict_types=1);

namespace Modules\Cart\Http\Controllers;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Cart\Http\CartOwnerResolver;
use Modules\Cart\Infrastructure\Queries\CartView;

/**
 * Halaman keranjang storefront. Perubahan isi lewat /api/v1/cart; halaman ini hanya membaca,
 * jadi pengunjung baru tidak dibuatkan keranjang atau cookie.
 */
final class CartPageController
{
    public function __invoke(Request $request, CartOwnerResolver $owners, CartView $view, Config $config): Response
    {
        return Inertia::render('Cart/Show', [
            'cart' => $view->for($owners->resolve($request)),
            'max_qty' => (int) $config->get('cart.max_qty_per_item'),
        ]);
    }
}
