<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts\Exceptions;

use DomainException;
use Modules\Customer\Domain\Contracts\Wishlists;

final class WishlistFull extends DomainException
{
    public static function make(): self
    {
        return new self('Wishlist sudah berisi '.Wishlists::LIMIT.' produk. Hapus beberapa dulu.');
    }
}
