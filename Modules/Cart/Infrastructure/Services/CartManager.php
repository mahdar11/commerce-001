<?php

declare(strict_types=1);

namespace Modules\Cart\Infrastructure\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Modules\Cart\Domain\Exceptions\CartItemRejected;
use Modules\Cart\Domain\ValueObjects\CartOwner;
use Modules\Cart\Infrastructure\Models\Cart;
use Modules\Cart\Infrastructure\Models\CartItem;
use Modules\Catalog\Domain\Contracts\PriceLine;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Inventory\Domain\Contracts\StockAvailability;

/**
 * Mengubah isi keranjang (FSD §3). Setiap perubahan mengunci baris keranjang lebih dulu, jadi
 * dua tab yang menambah barang bersamaan tidak melewati batas 10 per varian atau 50 baris.
 * Keranjang hanya menyimpan varian + qty; harga selalu dari PriceResolver.
 */
final class CartManager
{
    public function __construct(
        private readonly VariantDirectory $variants,
        private readonly PriceResolver $prices,
        private readonly StockAvailability $stock,
        private readonly Config $config,
    ) {}

    /**
     * @return bool true bila baris baru dibuat, false bila qty baris yang ada ditambah
     */
    public function add(CartOwner $owner, int $variantId, int $qty): bool
    {
        return DB::transaction(function () use ($owner, $variantId, $qty): bool {
            $cart = $this->lockForWrite($owner);

            $snapshot = $this->variants->find([$variantId])[$variantId] ?? null;
            if ($snapshot === null || ! $snapshot->purchasable) {
                throw CartItemRejected::unavailable();
            }

            $item = CartItem::query()->where('cart_id', $cart->id)->where('variant_id', $variantId)->first();
            $inCart = $item === null ? 0 : $item->qty;
            $newQty = $inCart + $qty;

            if ($newQty > $this->maxQty()) {
                throw CartItemRejected::tooManyOfVariant($this->maxQty(), $inCart);
            }

            if ($item === null && CartItem::query()->where('cart_id', $cart->id)->count() >= $this->maxLines()) {
                throw CartItemRejected::tooManyLines($this->maxLines());
            }

            $this->assertStock($variantId, $newQty);

            // Harga yang dilihat pembeli saat menambah; acuan peringatan "harga berubah".
            $price = $this->unitPriceIn($cart, $variantId, $newQty, $owner->customerId);

            if ($item === null) {
                CartItem::create(['cart_id' => $cart->id, 'variant_id' => $variantId, 'qty' => $newQty, 'added_unit_price' => $price]);

                return true;
            }

            $item->update(['qty' => $newQty, 'added_unit_price' => $price]);

            return false;
        });
    }

    public function update(CartOwner $owner, int $itemId, int $qty): void
    {
        DB::transaction(function () use ($owner, $itemId, $qty): void {
            $item = $this->lockedItem($owner, $itemId);

            $snapshot = $this->variants->find([$item->variant_id])[$item->variant_id] ?? null;
            if ($snapshot === null || ! $snapshot->purchasable) {
                throw CartItemRejected::noLongerAvailable();
            }

            if ($qty > $item->qty) {
                $this->assertStock($item->variant_id, $qty);
            }

            $item->update(['qty' => $qty]);
            $this->touch($owner, $item->cart_id);
        });
    }

    public function remove(CartOwner $owner, int $itemId): void
    {
        DB::transaction(function () use ($owner, $itemId): void {
            $item = $this->lockedItem($owner, $itemId);
            $item->delete();
            $this->touch($owner, $item->cart_id);
        });
    }

    /**
     * Gabungkan keranjang tamu ke keranjang pembeli saat login atau daftar (AC-15): qty dijumlahkan,
     * dipotong ke stok tersedia dan batas per varian. Baris yang tidak bisa dibeli lagi dilewati;
     * baris yang stoknya habis tetap disimpan 1 pcs agar pembeli melihat tandanya.
     */
    public function mergeGuestInto(string $guestToken, int $customerId): void
    {
        DB::transaction(function () use ($guestToken, $customerId): void {
            $guest = Cart::query()
                ->where('token', CartOwner::guest($guestToken)->tokenHash())
                ->whereNull('customer_id')
                ->lockForUpdate()
                ->first();

            if ($guest === null) {
                return;
            }

            if ($guest->expires_at !== null && $guest->expires_at->isPast()) {
                $guest->delete();

                return;
            }

            $member = $this->lockForWrite(CartOwner::customer($customerId));
            $guestItems = CartItem::query()->where('cart_id', $guest->id)->orderBy('id')->get();
            $variantIds = array_values($guestItems->pluck('variant_id')->map(fn ($id) => (int) $id)->all());
            $snapshots = $this->variants->find($variantIds);
            $available = $this->stock->availableFor($variantIds);
            $lines = CartItem::query()->where('cart_id', $member->id)->count();

            foreach ($guestItems as $guestItem) {
                if (! ($snapshots[$guestItem->variant_id] ?? null)?->purchasable) {
                    continue;
                }

                $existing = CartItem::query()->where('cart_id', $member->id)->where('variant_id', $guestItem->variant_id)->first();

                if ($existing === null && $lines >= $this->maxLines()) {
                    continue;
                }

                $qty = max(1, min(($existing->qty ?? 0) + $guestItem->qty, $this->maxQty(), $available[$guestItem->variant_id] ?? 0));

                if ($existing === null) {
                    CartItem::create([
                        'cart_id' => $member->id,
                        'variant_id' => $guestItem->variant_id,
                        'qty' => $qty,
                        'added_unit_price' => $guestItem->added_unit_price,
                    ]);
                    $lines++;
                } else {
                    $existing->update(['qty' => $qty]);
                }
            }

            $guest->delete();
        });
    }

    public function pruneExpiredGuestCarts(): int
    {
        return Cart::query()->whereNull('customer_id')->where('expires_at', '<', now())->delete();
    }

    /**
     * Keranjang pemilik, dibuat bila belum ada, dalam keadaan terkunci.
     */
    private function lockForWrite(CartOwner $owner): Cart
    {
        $key = $owner->isGuest() ? ['token' => $owner->tokenHash()] : ['customer_id' => $owner->customerId];
        $expiresAt = $owner->isGuest() ? now()->addDays((int) $this->config->get('cart.guest_ttl_days')) : null;

        // insertOrIgnore aman saat dua request membuat keranjang bersamaan (indeks unik).
        Cart::query()->insertOrIgnore([...$key, 'expires_at' => $expiresAt, 'created_at' => now(), 'updated_at' => now()]);

        $cart = Cart::query()->where($key)->lockForUpdate()->firstOrFail();

        if ($owner->isGuest()) {
            // Token yang kedaluwarsa dipakai lagi: isinya dikosongkan dulu.
            if ($cart->expires_at !== null && $cart->expires_at->isPast()) {
                CartItem::query()->where('cart_id', $cart->id)->delete();
            }

            $cart->update(['expires_at' => $expiresAt]);
        }

        return $cart;
    }

    private function lockedItem(CartOwner $owner, int $itemId): CartItem
    {
        $cart = $this->find($owner);

        if ($cart === null) {
            throw (new ModelNotFoundException)->setModel(CartItem::class, [$itemId]);
        }

        Cart::query()->whereKey($cart->id)->lockForUpdate()->first();

        // Item harus milik keranjang pemilik ini; selain itu 404 (tidak membocorkan keberadaannya).
        return CartItem::query()->where('cart_id', $cart->id)->whereKey($itemId)->firstOrFail();
    }

    public function find(CartOwner $owner): ?Cart
    {
        if (! $owner->isGuest()) {
            return Cart::query()->where('customer_id', $owner->customerId)->first();
        }

        if ($owner->guestToken === null) {
            return null;
        }

        return Cart::query()
            ->where('token', $owner->tokenHash())
            ->whereNull('customer_id')
            ->where('expires_at', '>', now())
            ->first();
    }

    private function touch(CartOwner $owner, int $cartId): void
    {
        if ($owner->isGuest()) {
            Cart::query()->whereKey($cartId)->update(['expires_at' => now()->addDays((int) $this->config->get('cart.guest_ttl_days'))]);
        }
    }

    private function assertStock(int $variantId, int $qty): void
    {
        $available = $this->stock->availableFor([$variantId])[$variantId] ?? 0;

        if ($qty > $available) {
            throw CartItemRejected::notEnoughStock($available);
        }
    }

    /**
     * Harga satuan varian bila keranjang berisi baris saat ini dengan qty varian ini = $qty.
     */
    private function unitPriceIn(Cart $cart, int $variantId, int $qty, ?int $customerId): int
    {
        $lines = [];
        foreach (CartItem::query()->where('cart_id', $cart->id)->where('variant_id', '!=', $variantId)->get(['variant_id', 'qty']) as $item) {
            $lines[] = new PriceLine($item->variant_id, $item->qty);
        }
        $lines[] = new PriceLine($variantId, $qty);

        $price = $this->prices->unitPrices($lines, $customerId)[$variantId] ?? null;

        if ($price === null) {
            throw CartItemRejected::unavailable();
        }

        return $price->price->amount;
    }

    private function maxQty(): int
    {
        return (int) $this->config->get('cart.max_qty_per_item');
    }

    private function maxLines(): int
    {
        return (int) $this->config->get('cart.max_lines');
    }
}
