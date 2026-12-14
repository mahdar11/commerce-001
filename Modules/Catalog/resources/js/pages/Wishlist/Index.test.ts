import { cleanup, fireEvent, render, screen, within } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { ProductCard } from '../../types';
import Index from './Index.svelte';

const dialog = vi.hoisted(() => ({ confirmDialog: vi.fn(async () => true), reasonDialog: vi.fn(async () => null) }));
vi.mock('@/lib/dialog', () => dialog);

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return { Link, page: readable({ url: '/account/wishlist', props: { auth: { customer: { name: 'Siti' } }, categories: [] } }) };
});

const card = (slug: string, name: string, overrides: Partial<ProductCard> = {}): ProductCard => ({
    slug, name, price: 150000, price_varies: false, compare_at_price: null, image: null, in_stock: true, colors: [], badges: [], ...overrides,
});

describe('wishlist page', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('shows saved products and removes one without reloading', async () => {
        const fetchMock = vi.fn().mockResolvedValue({ ok: true, status: 200, json: async () => ({ data: { saved: false, count: 1 } }) });
        vi.stubGlobal('fetch', fetchMock);
        render(Index, { props: { products: [card('gamis-katun', 'Gamis Katun'), card('kemeja-linen', 'Kemeja Linen', { in_stock: false })], price_group: 'retail', limit: 100 } });

        expect(screen.getByText(/2 produk tersimpan/)).toBeTruthy();
        expect(screen.getByText('Stok habis')).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Hapus Gamis Katun dari wishlist' }));

        expect(await screen.findByText('Gamis Katun dihapus dari wishlist.')).toBeTruthy();
        expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/wishlist/gamis-katun');
        const list = within(screen.getByRole('main')).getByRole('list');
        expect(within(list).queryByText('Gamis Katun')).toBeNull();
        expect(within(list).getByText('Kemeja Linen')).toBeTruthy();
        expect(screen.getByText(/1 produk tersimpan/)).toBeTruthy();
        expect(dialog.confirmDialog).toHaveBeenCalledWith(expect.objectContaining({ title: 'Hapus Gamis Katun dari wishlist?', danger: true }));
    });

    it('invites the buyer to browse when nothing is saved', () => {
        render(Index, { props: { products: [], price_group: 'retail', limit: 100 } });

        expect(screen.getByText('Belum ada produk tersimpan.')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Lihat produk' }).getAttribute('href')).toBe('/');
    });

    it('says reseller prices are shown to resellers', () => {
        render(Index, { props: { products: [card('gamis-katun', 'Gamis Katun')], price_group: 'reseller', limit: 100 } });

        expect(screen.getByText(/harga reseller untuk 1 potong/)).toBeTruthy();
    });
});
