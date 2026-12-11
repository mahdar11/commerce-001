<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Http\Requests\WishlistRequest;
use Modules\Catalog\Infrastructure\Queries\StorefrontListingQuery;
use Modules\Catalog\Infrastructure\Queries\StorefrontProductQuery;
use Modules\Customer\Domain\Contracts\Exceptions\WishlistFull;
use Modules\Customer\Domain\Contracts\Wishlists;

/**
 * Wishlist pembeli (FR-03). Data disimpan modul Customer per id produk; di sini slug diterjemahkan
 * ke id dan kartu produk dibuat dengan harga dari PriceResolver untuk akun yang login.
 */
final class WishlistController
{
    public function __construct(
        private readonly Wishlists $wishlists,
        private readonly StorefrontProductQuery $products,
    ) {}

    public function index(Request $request, StorefrontListingQuery $listing): Response
    {
        $customerId = $this->customerId($request);
        $shelf = $listing->savedCards($this->wishlists->productIds($customerId), $customerId);

        return Inertia::render('Catalog/Wishlist/Index', [
            'products' => $shelf['cards'],
            'price_group' => $shelf['price_group'],
            'limit' => Wishlists::LIMIT,
        ]);
    }

    public function store(WishlistRequest $request): JsonResponse
    {
        $customerId = $this->customerId($request);
        $productId = $this->products->activeId($request->slug()) ?? abort(404);

        try {
            $added = $this->wishlists->add($customerId, $productId);
        } catch (WishlistFull $e) {
            throw ValidationException::withMessages(['product' => $e->getMessage()]);
        }

        return $this->state($customerId, true, $added ? 201 : 200);
    }

    /** Idempoten: produk yang tidak tersimpan (atau tidak ada) tetap dijawab 200. */
    public function destroy(Request $request, string $slug): JsonResponse
    {
        $customerId = $this->customerId($request);
        $productId = $this->products->idForSlug($slug);
        if ($productId !== null) {
            $this->wishlists->remove($customerId, $productId);
        }

        return $this->state($customerId, false, 200);
    }

    /**
     * Tamu menekan "simpan" di halaman produk: setelah login kembali ke produk itu. Tujuan dibangun
     * dari slug produk yang ada, bukan dari input bebas, jadi tidak bisa dipakai open redirect (T16).
     */
    public function login(Request $request, string $slug): RedirectResponse
    {
        $this->products->activeId($slug) ?? abort(404);
        $product = route('catalog.product.show', ['slug' => $slug]);

        if ($request->user('web') !== null) {
            return redirect($product);
        }
        $request->session()->put('url.intended', $product);

        return redirect()->route('customer.login');
    }

    private function state(int $customerId, bool $saved, int $status): JsonResponse
    {
        return response()->json(['data' => ['saved' => $saved, 'count' => $this->wishlists->count($customerId)]], $status);
    }

    private function customerId(Request $request): int
    {
        return (int) $request->user('web')?->getAuthIdentifier();
    }
}
