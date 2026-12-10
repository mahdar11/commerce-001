<?php

declare(strict_types=1);

namespace Modules\Cart\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Cart\Domain\ValueObjects\CartOwner;
use Modules\Cart\Http\CartOwnerResolver;
use Modules\Cart\Http\Requests\AddCartItemRequest;
use Modules\Cart\Http\Requests\UpdateCartItemRequest;
use Modules\Cart\Infrastructure\Queries\CartView;
use Modules\Cart\Infrastructure\Services\CartManager;

/**
 * API keranjang untuk tamu dan pembeli (FSD §10: /api/v1/cart). Penolakan domain
 * (CartItemRejected) dipetakan ke 422 oleh CartServiceProvider.
 */
final class CartController
{
    public function __construct(
        private readonly CartOwnerResolver $owners,
        private readonly CartManager $carts,
        private readonly CartView $view,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->view->for($this->owners->resolve($request)));
    }

    public function store(AddCartItemRequest $request): JsonResponse
    {
        $owner = $this->owners->resolve($request);

        if ($owner->isGuest() && $owner->guestToken === null) {
            $owner = CartOwner::guest(Str::random(40));
        }

        $created = $this->carts->add($owner, (int) $request->integer('variant_id'), (int) $request->integer('qty'));

        return $this->respond($owner, $created ? 201 : 200);
    }

    public function update(UpdateCartItemRequest $request, int $item): JsonResponse
    {
        $owner = $this->owners->resolve($request);
        $this->carts->update($owner, $item, (int) $request->integer('qty'));

        return $this->respond($owner);
    }

    public function destroy(Request $request, int $item): JsonResponse
    {
        $owner = $this->owners->resolve($request);
        $this->carts->remove($owner, $item);

        return $this->respond($owner);
    }

    private function respond(CartOwner $owner, int $status = 200): JsonResponse
    {
        $response = response()->json($this->view->for($owner), $status);

        // Cookie tamu dikirim ulang agar umurnya ikut diperpanjang.
        return $owner->guestToken === null ? $response : $response->withCookie($this->owners->cookie($owner->guestToken));
    }
}
