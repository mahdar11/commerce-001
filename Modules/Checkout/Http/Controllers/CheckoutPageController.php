<?php

declare(strict_types=1);

namespace Modules\Checkout\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Checkout\Application\ShowCheckout;

/** Halaman checkout. Keranjang kosong atau bermasalah dikembalikan ke /cart yang menjelaskan sebabnya. */
final class CheckoutPageController
{
    public function __invoke(Request $request, ShowCheckout $show): Response|RedirectResponse
    {
        $page = $show((int) $request->user('web')?->getAuthIdentifier());

        return $page === null ? to_route('cart.page') : Inertia::render('Checkout/Show', $page);
    }
}
