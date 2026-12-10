<?php

declare(strict_types=1);

namespace Modules\Cart\Http;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Modules\Cart\Domain\ValueObjects\CartOwner;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Menentukan pemilik keranjang dari request: pembeli yang login (guard web), atau tamu dari cookie.
 */
final class CartOwnerResolver
{
    public function __construct(private readonly Config $config) {}

    public function resolve(Request $request): CartOwner
    {
        $customer = $request->user('web');

        if ($customer !== null) {
            return CartOwner::customer((int) $customer->getAuthIdentifier());
        }

        $token = $request->cookie($this->cookieName());

        return CartOwner::guest(is_string($token) && $token !== '' ? $token : null);
    }

    /** Cookie http-only berumur sama dengan keranjang tamu (30 hari, diperpanjang tiap perubahan). */
    public function cookie(string $token): Cookie
    {
        return cookie(
            $this->cookieName(),
            $token,
            (int) $this->config->get('cart.guest_ttl_days') * 24 * 60,
            '/',
            null,
            (bool) $this->config->get('session.secure'),
            true,
            false,
            'lax',
        );
    }

    /** @return non-empty-string */
    public function cookieName(): string
    {
        $name = (string) $this->config->get('cart.cookie');

        return $name !== '' ? $name : throw new \LogicException('config cart.cookie kosong.');
    }
}
