import { afterEach, describe, expect, it } from 'vitest';
import { cartCount, countCart, syncCartCount } from './cartCount.svelte';

describe('cart count', () => {
    afterEach(() => syncCartCount({ store: { cart_count: 0 } }));

    it('follows the cart returned by the API over the number the page was loaded with', () => {
        countCart({ items: [{ qty: 2 }, { qty: 3 }] });

        expect(cartCount(1)).toBe(5);
    });

    it('takes the number of a fresh page from the server', () => {
        countCart({ items: [{ qty: 2 }] });
        syncCartCount({ store: { cart_count: 7 } });

        expect(cartCount(1)).toBe(7);
    });

    it('keeps the last number when a response has no cart or store data', () => {
        countCart({ items: [{ qty: 2 }] });
        countCart({});
        syncCartCount({ store: null });

        expect(cartCount(1)).toBe(2);
    });
});
