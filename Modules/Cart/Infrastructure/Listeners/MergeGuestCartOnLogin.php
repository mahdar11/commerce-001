<?php

declare(strict_types=1);

namespace Modules\Cart\Infrastructure\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Modules\Cart\Infrastructure\Services\CartManager;

/**
 * AC-15: keranjang tamu digabung ke keranjang pembeli saat login atau daftar (keduanya memicu Login).
 */
final class MergeGuestCartOnLogin
{
    public function __construct(
        private readonly Request $request,
        private readonly CartManager $carts,
        private readonly Config $config,
    ) {}

    public function handle(Login $event): void
    {
        if ($event->guard !== 'web') {
            return;
        }

        $name = (string) $this->config->get('cart.cookie');
        $token = $this->request->cookie($name);

        if (! is_string($token) || $token === '') {
            return;
        }

        $this->carts->mergeGuestInto($token, (int) $event->user->getAuthIdentifier());
        Cookie::queue(Cookie::forget($name));
    }
}
