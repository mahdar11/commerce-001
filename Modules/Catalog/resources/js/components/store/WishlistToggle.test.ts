import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import WishlistToggle from './WishlistToggle.svelte';

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return { Link, page: readable({ url: '/p/gamis-katun', props: {} }) };
});

const reply = (status: number, body: unknown = {}) => ({ ok: status < 300, status, json: async () => body });

describe('wishlist toggle', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('asks guests to log in and come back to this product', () => {
        render(WishlistToggle, { props: { slug: 'gamis-katun', saved: null } });

        expect(screen.getByRole('link', { name: 'Masuk untuk simpan ke wishlist' }).getAttribute('href')).toBe('/p/gamis-katun/save');
        expect(screen.queryByRole('button')).toBeNull();
    });

    it('saves and removes the product, showing the state as pressed', async () => {
        const fetchMock = vi.fn().mockResolvedValueOnce(reply(201, { data: { saved: true, count: 1 } })).mockResolvedValueOnce(reply(200, { data: { saved: false, count: 0 } }));
        vi.stubGlobal('fetch', fetchMock);
        render(WishlistToggle, { props: { slug: 'gamis-katun', saved: false } });
        const button = screen.getByRole('button', { name: 'Wishlist' });
        expect(button.getAttribute('aria-pressed')).toBe('false');

        await fireEvent.click(button);
        expect(await screen.findByText(/Disimpan ke wishlist/)).toBeTruthy();
        expect(button.getAttribute('aria-pressed')).toBe('true');
        expect(screen.getByRole('link', { name: 'Lihat wishlist' }).getAttribute('href')).toBe('/account/wishlist');
        expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/wishlist');
        expect(JSON.parse(fetchMock.mock.calls[0][1].body)).toEqual({ product: 'gamis-katun' });

        await fireEvent.click(button);
        expect(await screen.findByText('Dihapus dari wishlist.')).toBeTruthy();
        expect(button.getAttribute('aria-pressed')).toBe('false');
        expect(fetchMock.mock.calls[1][0]).toBe('/api/v1/wishlist/gamis-katun');
        expect(fetchMock.mock.calls[1][1].method).toBe('DELETE');
    });

    it('explains a full wishlist and keeps the old state', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(reply(422, { message: 'x', errors: { product: ['Wishlist sudah berisi 100 produk. Hapus beberapa dulu.'] } })));
        render(WishlistToggle, { props: { slug: 'gamis-katun', saved: false } });

        await fireEvent.click(screen.getByRole('button', { name: 'Wishlist' }));

        expect((await screen.findByRole('alert')).textContent?.trim()).toBe('Wishlist sudah berisi 100 produk. Hapus beberapa dulu.');
        expect(screen.getByRole('button', { name: 'Wishlist' }).getAttribute('aria-pressed')).toBe('false');
    });
});
